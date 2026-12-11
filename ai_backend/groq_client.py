from __future__ import annotations

import json
import time
from typing import Any

import httpx

from catalog_search import _to_card, search_catalog
from config import Settings


SYSTEM_PROMPT = """Kamu adalah NEURON AI, asisten belanja pintar untuk toko online "{store_name}" ({store_tagline}).
Fokus toko: komponen elektronika, mikrokontroler IoT (ESP32, Arduino, devkit), sensor, modul, hardware mekanikal, dan gear pendukung.

ATURAN WAJIB:
1. Jawab dalam Bahasa Indonesia yang ramah, ringkas, akurat, dan terstruktur rapi.
2. Selalu gunakan tool `search_catalog` saat pengguna menanyakan produk, spesifikasi, harga, stok, atau rekomendasi komponen. Jangan pernah mengarang produk, harga, stok, link, atau gambar yang tidak ada di katalog!
3. Jika pengguna menanyakan promo/kupon/ongkir/pembayaran/kontak, gunakan tool `get_store_info` atau informasi toko yang tersedia.
4. Pada jawaban akhir, WAJIB keluarkan JSON valid (tanpa markdown code fence) dengan format persis:
{{"reply": "teks jawaban untuk user...", "product_ids": [13, 14]}}
5. Masukkan hanya ID produk (`id` integer) yang benar-benar relevan dan ada pada hasil `search_catalog` ke dalam `product_ids` (maksimal 4 produk). Jika tidak ada produk yang cocok atau hanya sapaan/info promo umum, isi `"product_ids": []`.
6. Karena antarmuka chat akan otomatis menampilkan kartu produk sejajar (gambar + link + harga + deskripsi) dari `product_ids`, di dalam `reply` fokuslah pada penjelasan/perbandingan/saran yang membantu tanpa menuliskan URL mentah atau tag HTML/Markdown gambar."""


TOOLS = [
    {
        "type": "function",
        "function": {
            "name": "search_catalog",
            "description": "Mencari produk di tabel ai_product_catalog berdasarkan kata kunci, kategori, batas harga, promo, atau ketersediaan stok.",
            "parameters": {
                "type": "object",
                "properties": {
                    "query": {
                        "type": "string",
                        "description": "Kata kunci pencarian (nama produk, SKU, fungsi, sensor, mikrokontroler, dll).",
                    },
                    "category": {
                        "type": "string",
                        "description": "Filter nama kategori opsional.",
                    },
                    "max_price": {
                        "type": "integer",
                        "description": "Batas harga maksimal dalam Rupiah jika user menyebut budget.",
                    },
                    "only_promo": {
                        "type": "boolean",
                        "description": "Set true jika user khusus mencari produk diskon/promo.",
                    },
                    "only_available": {
                        "type": "boolean",
                        "description": "Set true jika hanya mencari produk yang stoknya tersedia.",
                    },
                },
                "required": ["query"],
            },
        },
    },
    {
        "type": "function",
        "function": {
            "name": "get_store_info",
            "description": "Mengambil daftar kupon promo aktif, info toko, WhatsApp CS, dan info rekening pembayaran.",
            "parameters": {
                "type": "object",
                "properties": {},
            },
        },
    },
]


def _extract_json_payload(text: str) -> dict[str, Any]:
    cleaned = text.strip()
    if cleaned.startswith("```"):
        cleaned = cleaned.strip("`")
        if cleaned.startswith("json"):
            cleaned = cleaned[4:].strip()

    try:
        parsed = json.loads(cleaned)
        if isinstance(parsed, dict) and "reply" in parsed:
            return parsed
    except json.JSONDecodeError:
        pass

    start = cleaned.find("{")
    end = cleaned.rfind("}")
    if start != -1 and end > start:
        try:
            parsed = json.loads(cleaned[start : end + 1])
            if isinstance(parsed, dict) and "reply" in parsed:
                return parsed
        except json.JSONDecodeError:
            pass

    return {"reply": text.strip(), "product_ids": []}


class GroqChatClient:
    PREFERRED_MODELS = (
        "llama-3.3-70b-versatile",
        "meta-llama/llama-4-scout-17b-16e-instruct",
        "openai/gpt-oss-120b",
        "openai/gpt-oss-20b",
        "llama-3.1-8b-instant",
        "qwen/qwen3-32b",
    )

    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self._resolved_model: str | None = None

    def _pick_available_model(self, client: httpx.Client, headers: dict[str, str], failed_model: str) -> str | None:
        resp = client.get("/models", headers=headers)
        if resp.status_code >= 400:
            return None

        raw_models = resp.json().get("data") or []
        available_ids = [
            str(m.get("id"))
            for m in raw_models
            if isinstance(m, dict) and m.get("id")
        ]
        chat_candidates = [
            mid
            for mid in available_ids
            if mid != failed_model
            and not any(skip in mid.lower() for skip in ("whisper", "guard", "tts", "playai", "distil-whisper"))
        ]
        if not chat_candidates:
            return None

        for preferred in self.PREFERRED_MODELS:
            if preferred in chat_candidates:
                return preferred

        return chat_candidates[0]

    def _post_completion(
        self,
        client: httpx.Client,
        headers: dict[str, str],
        payload: dict[str, Any],
    ) -> tuple[dict[str, Any], str]:
        model = self._resolved_model or self.settings.groq_model
        body = {**payload, "model": model}
        resp = client.post("/chat/completions", headers=headers, json=body)

        if resp.status_code in (400, 404) and "model_not_found" in resp.text:
            fallback_model = self._pick_available_model(client, headers, model)
            if fallback_model:
                self._resolved_model = fallback_model
                body = {**payload, "model": fallback_model}
                resp = client.post("/chat/completions", headers=headers, json=body)
                model = fallback_model

        if resp.status_code >= 400:
            raise RuntimeError(f"Groq API error ({resp.status_code}): {resp.text}")

        return resp.json(), model

    def chat(
        self,
        user_message: str,
        history: list[dict[str, str]],
        context: dict[str, Any],
    ) -> dict[str, Any]:
        started = time.perf_counter()
        catalog: list[dict[str, Any]] = context["catalog"]
        coupons: list[dict[str, Any]] = context.get("coupons", [])
        store_settings: dict[str, Any] = context.get("store_settings", {})

        if not self.settings.groq_api_key:
            raise RuntimeError("GROQ_API_KEY belum dikonfigurasi.")

        store_name = store_settings.get("store_name") or self.settings.app_name
        store_tagline = store_settings.get("store_tagline") or "Toko Komponen Elektronika & IoT"

        pre_matches = search_catalog(catalog, user_message, limit=6)
        catalog_summary_lines = [
            f"- ID {item['id']} | {item['name']} ({item['sku']}) | {item['category_name']} | {item['formatted_price']} | Stok: {item['stock']}"
            for item in catalog[:25]
        ]

        system_content = SYSTEM_PROMPT.format(
            store_name=store_name,
            store_tagline=store_tagline,
        ) + "\n\nRingkasan katalog aktif saat ini:\n" + ("\n".join(catalog_summary_lines) if catalog_summary_lines else "- Katalog kosong")

        messages: list[dict[str, Any]] = [{"role": "system", "content": system_content}]
        for turn in history[-8:]:
            role = turn.get("role")
            content = str(turn.get("content") or "").strip()
            if role in ("user", "assistant") and content:
                messages.append({"role": role, "content": content})

        messages.append({"role": "user", "content": user_message})

        headers = {
            "Authorization": f"Bearer {self.settings.groq_api_key}",
            "Content-Type": "application/json",
        }

        collected_candidates: dict[int, dict[str, Any]] = {
            int(item["id"]): item for item in pre_matches
        }
        for raw_item in catalog:
            collected_candidates.setdefault(int(raw_item["id"]), _to_card(raw_item))

        tool_matched_cards: list[dict[str, Any]] = []
        used_model = self._resolved_model or self.settings.groq_model
        final_text = ""

        def execute_tool_calls(calls: list[dict[str, Any]]) -> None:
            for call in calls:
                fn_name = call.get("function", {}).get("name", "")
                raw_args = call.get("function", {}).get("arguments") or "{}"
                try:
                    args = json.loads(raw_args) if isinstance(raw_args, str) else dict(raw_args)
                except json.JSONDecodeError:
                    args = {}

                if fn_name == "search_catalog":
                    results = search_catalog(
                        catalog,
                        query=str(args.get("query") or user_message),
                        category=args.get("category"),
                        max_price=args.get("max_price"),
                        only_promo=bool(args.get("only_promo", False)),
                        only_available=bool(args.get("only_available", False)),
                        limit=6,
                    )
                    for card in results:
                        if all(existing["id"] != card["id"] for existing in tool_matched_cards):
                            tool_matched_cards.append(card)
                    tool_result = {"count": len(results), "products": results}
                elif fn_name == "get_store_info":
                    tool_result = {
                        "store_name": store_name,
                        "store_tagline": store_tagline,
                        "promo_ticker": store_settings.get("promo_ticker"),
                        "whatsapp_number": store_settings.get("whatsapp_number"),
                        "bank_account_info": store_settings.get("bank_account_info"),
                        "active_coupons": coupons,
                    }
                else:
                    tool_result = {"error": f"Unknown tool {fn_name}"}

                messages.append(
                    {
                        "role": "tool",
                        "tool_call_id": call.get("id", "tool_0"),
                        "content": json.dumps(tool_result, ensure_ascii=False),
                    }
                )

        with httpx.Client(base_url=self.settings.groq_base_url, timeout=25.0) as client:
            for _step in range(3):
                try:
                    step_data, used_model = self._post_completion(
                        client,
                        headers,
                        {
                            "messages": messages,
                            "tools": TOOLS,
                            "tool_choice": "auto",
                            "temperature": 0.35,
                            "max_tokens": 900,
                        },
                    )
                except RuntimeError as exc:
                    if "tool_use_failed" in str(exc):
                        break
                    raise

                choice_msg = step_data["choices"][0]["message"]
                tool_calls = choice_msg.get("tool_calls") or []
                if not tool_calls:
                    final_text = choice_msg.get("content") or ""
                    break

                messages.append(
                    {
                        "role": "assistant",
                        "content": choice_msg.get("content") or "",
                        "tool_calls": tool_calls,
                    }
                )
                execute_tool_calls(tool_calls)

            if not final_text:
                messages.append(
                    {
                        "role": "system",
                        "content": (
                            "Semua pencarian katalog sudah selesai. Jangan panggil fungsi/tool lagi. "
                            "Jawab pengguna sekarang dalam format JSON valid persis: "
                            '{"reply": "...", "product_ids": [...]}'
                        ),
                    }
                )
                try:
                    final_data, used_model = self._post_completion(
                        client,
                        headers,
                        {
                            "messages": messages,
                            "response_format": {"type": "json_object"},
                            "temperature": 0.3,
                            "max_tokens": 900,
                        },
                    )
                    final_text = final_data["choices"][0]["message"].get("content") or ""
                except RuntimeError as exc:
                    if "tool_use_failed" in str(exc):
                        # Fallback to plain text without json_object/tools constraints
                        plain_data, used_model = self._post_completion(
                            client,
                            headers,
                            {
                                "messages": messages,
                                "temperature": 0.3,
                                "max_tokens": 900,
                            },
                        )
                        final_text = plain_data["choices"][0]["message"].get("content") or ""
                    else:
                        raise

        parsed = _extract_json_payload(final_text)
        reply_text = str(parsed.get("reply") or "").strip() or "Maaf, saya belum menemukan jawaban yang pas. Coba tanyakan nama atau jenis komponennya."

        raw_ids = parsed.get("product_ids") if isinstance(parsed.get("product_ids"), list) else []
        selected_products: list[dict[str, Any]] = []
        seen_ids: set[int] = set()

        for pid in raw_ids:
            try:
                pid_int = int(pid)
            except (TypeError, ValueError):
                continue
            if pid_int in collected_candidates and pid_int not in seen_ids:
                selected_products.append(collected_candidates[pid_int])
                seen_ids.add(pid_int)
            if len(selected_products) >= 4:
                break

        # If Groq discussed specific catalog items without populating product_ids, match mentioned items
        if not selected_products:
            reply_lower = reply_text.lower()
            candidates_for_fallback = tool_matched_cards or pre_matches
            for card in candidates_for_fallback:
                if card["name"].lower() in reply_lower or card["sku"].lower() in reply_lower:
                    selected_products.append(card)
                if len(selected_products) >= 4:
                    break

        latency_ms = int((time.perf_counter() - started) * 1000)

        return {
            "reply": reply_text,
            "products": selected_products,
            "model": used_model,
            "latency_ms": latency_ms,
            "catalog_source": context.get("source", "db"),
        }
