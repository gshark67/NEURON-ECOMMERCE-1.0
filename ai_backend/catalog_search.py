from __future__ import annotations

import json
import os
import re
import shutil
import sqlite3
import subprocess
from pathlib import Path
from typing import Any

from config import BASE_DIR, Settings

try:
    import pymysql  # type: ignore
except ImportError:
    pymysql = None


SYNONYM_GROUPS: list[tuple[set[str], list[str]]] = [
    ({"suhu", "temperatur", "temperature", "panas", "dingin", "cuaca"}, ["dht11", "dht22", "suhu", "temperature"]),
    ({"kelembaban", "kelembapan", "humidity", "lembab"}, ["dht11", "kelembaban", "humidity"]),
    ({"jarak", "distance", "sonar", "ultrasonic", "ultrasonik", "ping", "halangan"}, ["hc-sr04", "hcsr04", "ultrasonik", "ultrasonic", "jarak"]),
    ({"esp", "esp32", "s3", "mcu", "mikrokontroler", "microcontroller", "wifi", "bluetooth", "ble", "iot", "devkit"}, ["esp32", "esp", "iot", "micro", "controller", "mcu"]),
    ({"sensor", "deteksi", "modul", "module"}, ["sensor", "module", "modul"]),
    ({"keyboard", "keycap", "keycaps", "switch", "thock", "mekanikal"}, ["keyboard", "keycap", "mechanical"]),
    ({"cyberdeck", "crt", "monitor", "terminal", "mini"}, ["cyberdeck", "terminal", "monitor"]),
    ({"audio", "headphone", "iem", "dac", "amp", "musik", "suara"}, ["audio", "headphone", "dac"]),
    ({"game", "handheld", "konsol", "arcade", "fightpad"}, ["handheld", "arcade", "console"]),
]

GENERIC_BROWSE_TOKENS = {
    "produk", "product", "barang", "item", "katalog", "catalog", "daftar",
    "list", "semua", "all", "jual", "rekomendasi", "rekomendasikan", "ada",
    "apa", "saja", "cari", "carikan", "tampilkan", "lihat", "ready", "stok",
    "halo", "hai", "hi", "hello", "tolong", "bantu", "dong", "yang", "untuk",
    "buat", "proyek", "project", "komponen", "elektronika", "neuron", "shop",
}

CHEAP_TOKENS = {"murah", "termurah", "hemat", "budget", "terjangkau", "ekonomis"}
PROMO_TOKENS = {"promo", "diskon", "sale", "potongan", "hemat", "kupon"}


def _parse_json_maybe(value: Any) -> Any:
    if isinstance(value, str):
        try:
            return json.loads(value)
        except json.JSONDecodeError:
            return value
    return value


def _normalize_row(row: dict[str, Any]) -> dict[str, Any]:
    return {
        "id": int(row.get("product_id") or row.get("id") or 0),
        "catalog_id": int(row.get("id") or 0),
        "category_id": int(row.get("category_id") or 0),
        "category_name": str(row.get("category_name") or "Komponen"),
        "category_slug": str(row.get("category_slug") or ""),
        "sku": str(row.get("sku") or ""),
        "name": str(row.get("name") or ""),
        "slug": str(row.get("slug") or ""),
        "product_url": str(row.get("product_url") or f"/product/{row.get('slug', '')}"),
        "image_url": str(row.get("image_url") or "/images/neuron-logo.jpeg"),
        "badge": row.get("badge"),
        "price": int(row.get("price") or 0),
        "sale_price": int(row["sale_price"]) if row.get("sale_price") is not None else None,
        "effective_price": int(row.get("effective_price") or row.get("price") or 0),
        "formatted_price": str(row.get("formatted_price") or ""),
        "original_formatted_price": row.get("original_formatted_price"),
        "discount_percent": int(row.get("discount_percent") or 0),
        "stock": int(row.get("stock") or 0),
        "is_available": bool(int(row["is_available"])) if isinstance(row.get("is_available"), (int, str)) else bool(row.get("is_available")),
        "is_active": bool(int(row["is_active"])) if isinstance(row.get("is_active"), (int, str)) else bool(row.get("is_active", True)),
        "is_featured": bool(int(row["is_featured"])) if isinstance(row.get("is_featured"), (int, str)) else bool(row.get("is_featured", False)),
        "sold_count": int(row.get("sold_count") or 0),
        "short_description": str(row.get("short_description") or ""),
        "specs_text": str(row.get("specs_text") or ""),
        "specs_json": _parse_json_maybe(row.get("specs_json")),
        "keywords": str(row.get("keywords") or ""),
        "use_cases": str(row.get("use_cases") or ""),
        "search_blob": str(row.get("search_blob") or "").lower(),
    }


def _to_card(item: dict[str, Any]) -> dict[str, Any]:
    return {
        "id": item["id"],
        "catalog_id": item["catalog_id"],
        "name": item["name"],
        "slug": item["slug"],
        "sku": item["sku"],
        "category_name": item["category_name"],
        "category_slug": item["category_slug"],
        "badge": item["badge"],
        "price": item["price"],
        "sale_price": item["sale_price"],
        "effective_price": item["effective_price"],
        "formatted_price": item["formatted_price"],
        "original_formatted_price": item["original_formatted_price"],
        "discount_percent": item["discount_percent"],
        "stock": item["stock"],
        "is_available": item["is_available"],
        "short_description": item["short_description"],
        "specs_text": item["specs_text"],
        "image_url": item["image_url"],
        "product_url": item["product_url"],
    }


class CatalogRepository:
    """Reads AI-indexed products, coupons, and store settings directly from DB."""

    CATALOG_SQL = (
        "SELECT id, product_id, category_id, category_name, category_slug, sku, name, slug, "
        "product_url, image_url, badge, price, sale_price, effective_price, formatted_price, "
        "original_formatted_price, discount_percent, stock, is_available, is_active, is_featured, "
        "sold_count, short_description, specs_text, specs_json, keywords, use_cases, search_blob "
        "FROM ai_product_catalog WHERE is_active = 1 "
        "ORDER BY is_available DESC, is_featured DESC, sold_count DESC, id DESC LIMIT 500"
    )

    COUPONS_SQL = (
        "SELECT code, type, value, min_order, expires_at FROM coupons "
        "WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP) "
        "ORDER BY value DESC LIMIT 10"
    )

    SETTINGS_SQL = (
        "SELECT `key`, `value` FROM store_settings "
        "WHERE `key` IN ('store_name', 'store_tagline', 'promo_ticker', 'whatsapp_number', 'bank_account_info')"
    )

    def __init__(self, settings: Settings) -> None:
        self.settings = settings

    def fetch_context(self, snapshot: dict[str, Any] | None = None) -> dict[str, Any]:
        if snapshot and isinstance(snapshot.get("catalog"), list):
            return {
                "catalog": [_normalize_row(r) for r in snapshot["catalog"]],
                "coupons": snapshot.get("coupons", []),
                "store_settings": snapshot.get("store_settings", {}),
                "source": "snapshot",
            }

        if self.settings.db_connection == "sqlite":
            return self._fetch_sqlite()

        return self._fetch_mysql()

    def _fetch_sqlite(self) -> dict[str, Any]:
        db_path = Path(self.settings.db_database)
        if not db_path.is_absolute():
            db_path = BASE_DIR / db_path
        if not db_path.exists():
            db_path = BASE_DIR / "database" / "database.sqlite"

        conn = sqlite3.connect(str(db_path))
        conn.row_factory = sqlite3.Row
        try:
            catalog_rows = [dict(r) for r in conn.execute(self.CATALOG_SQL).fetchall()]
            coupon_rows = [dict(r) for r in conn.execute(self.COUPONS_SQL).fetchall()]
            settings_rows = conn.execute(
                "SELECT key, value FROM store_settings "
                "WHERE key IN ('store_name', 'store_tagline', 'promo_ticker', 'whatsapp_number', 'bank_account_info')"
            ).fetchall()
            store_settings = {r["key"]: r["value"] for r in settings_rows}
        finally:
            conn.close()

        return {
            "catalog": [_normalize_row(r) for r in catalog_rows],
            "coupons": coupon_rows,
            "store_settings": store_settings,
            "source": "sqlite",
        }

    def _fetch_mysql(self) -> dict[str, Any]:
        if pymysql is not None:
            return self._fetch_pymysql()
        return self._fetch_mysql_cli()

    def _fetch_pymysql(self) -> dict[str, Any]:
        host = "127.0.0.1" if self.settings.db_host == "localhost" else self.settings.db_host
        conn = pymysql.connect(
            host=host,
            port=self.settings.db_port,
            user=self.settings.db_username,
            password=self.settings.db_password,
            database=self.settings.db_database,
            charset="utf8mb4",
            cursorclass=pymysql.cursors.DictCursor,
            connect_timeout=5,
            read_timeout=5,
        )
        try:
            with conn.cursor() as cur:
                cur.execute(self.CATALOG_SQL)
                catalog_rows = list(cur.fetchall())
                cur.execute(self.COUPONS_SQL)
                coupon_rows = list(cur.fetchall())
                cur.execute(self.SETTINGS_SQL)
                store_settings = {r["key"]: r["value"] for r in cur.fetchall()}
        finally:
            conn.close()

        return {
            "catalog": [_normalize_row(r) for r in catalog_rows],
            "coupons": coupon_rows,
            "store_settings": store_settings,
            "source": "pymysql",
        }

    def _run_mysql_cli_json(self, query: str) -> list[dict[str, Any]]:
        binary = shutil.which("mariadb") or shutil.which("mysql")
        if not binary:
            raise RuntimeError("Neither pymysql nor mariadb/mysql CLI is available.")

        env = os.environ.copy()
        if self.settings.db_password:
            env["MYSQL_PWD"] = self.settings.db_password

        cmd = [
            binary,
            f"--host={self.settings.db_host}",
            f"--port={self.settings.db_port}",
            f"--user={self.settings.db_username}",
            "--default-character-set=utf8mb4",
            "--batch",
            "--raw",
            "--skip-column-names",
            self.settings.db_database,
            "-e",
            query,
        ]
        result = subprocess.run(cmd, env=env, capture_output=True, text=True, timeout=8)
        if result.returncode != 0:
            raise RuntimeError(result.stderr.strip() or "MySQL CLI query failed.")

        rows: list[dict[str, Any]] = []
        for line in result.stdout.splitlines():
            line = line.strip()
            if not line:
                continue
            rows.append(json.loads(line))
        return rows

    def _fetch_mysql_cli(self) -> dict[str, Any]:
        catalog_json_sql = (
            "SELECT JSON_OBJECT("
            "'id', id, 'product_id', product_id, 'category_id', category_id, "
            "'category_name', category_name, 'category_slug', category_slug, "
            "'sku', sku, 'name', name, 'slug', slug, 'product_url', product_url, "
            "'image_url', image_url, 'badge', badge, 'price', price, 'sale_price', sale_price, "
            "'effective_price', effective_price, 'formatted_price', formatted_price, "
            "'original_formatted_price', original_formatted_price, 'discount_percent', discount_percent, "
            "'stock', stock, 'is_available', is_available, 'is_active', is_active, "
            "'is_featured', is_featured, 'sold_count', sold_count, "
            "'short_description', short_description, 'specs_text', specs_text, "
            "'specs_json', specs_json, 'keywords', keywords, 'use_cases', use_cases, "
            "'search_blob', search_blob"
            ") FROM ai_product_catalog WHERE is_active = 1 "
            "ORDER BY is_available DESC, is_featured DESC, sold_count DESC, id DESC LIMIT 500;"
        )
        coupons_json_sql = (
            "SELECT JSON_OBJECT("
            "'code', code, 'type', type, 'value', value, 'min_order', min_order, "
            "'expires_at', DATE_FORMAT(expires_at, '%Y-%m-%d')"
            ") FROM coupons WHERE is_active = 1 "
            "AND (expires_at IS NULL OR expires_at > NOW()) "
            "ORDER BY value DESC LIMIT 10;"
        )
        settings_json_sql = (
            "SELECT JSON_OBJECT('key', `key`, 'value', `value`) "
            "FROM store_settings "
            "WHERE `key` IN ('store_name', 'store_tagline', 'promo_ticker', 'whatsapp_number', 'bank_account_info');"
        )

        catalog_rows = self._run_mysql_cli_json(catalog_json_sql)
        coupon_rows = self._run_mysql_cli_json(coupons_json_sql)
        settings_rows = self._run_mysql_cli_json(settings_json_sql)
        store_settings = {str(r["key"]): r["value"] for r in settings_rows if r.get("key")}

        return {
            "catalog": [_normalize_row(r) for r in catalog_rows],
            "coupons": coupon_rows,
            "store_settings": store_settings,
            "source": "mysql_cli",
        }


def tokenize_query(text: str) -> list[str]:
    raw_tokens = re.findall(r"[a-z0-9]+", text.lower())
    expanded: list[str] = []
    for tok in raw_tokens:
        if len(tok) >= 2 and tok not in expanded:
            expanded.append(tok)

    joined_lower = text.lower()
    for trigger_set, extras in SYNONYM_GROUPS:
        if any(t in raw_tokens or t in joined_lower for t in trigger_set):
            for extra in extras:
                if extra not in expanded:
                    expanded.append(extra)
    return expanded


def search_catalog(
    catalog: list[dict[str, Any]],
    query: str,
    category: str | None = None,
    max_price: int | None = None,
    only_promo: bool = False,
    only_available: bool = False,
    limit: int = 6,
) -> list[dict[str, Any]]:
    """Score and rank products from ai_product_catalog."""
    tokens = tokenize_query(query)
    meaningful_tokens = [t for t in tokens if t not in GENERIC_BROWSE_TOKENS]
    wants_cheap = any(t in CHEAP_TOKENS for t in tokens)
    wants_promo = only_promo or any(t in PROMO_TOKENS for t in tokens)

    filtered: list[dict[str, Any]] = []
    for item in catalog:
        if only_available and not item["is_available"]:
            continue
        if wants_promo and item["discount_percent"] <= 0:
            continue
        if max_price is not None and max_price > 0 and item["effective_price"] > max_price:
            continue
        if category:
            cat_lower = category.strip().lower()
            if cat_lower not in item["category_name"].lower() and cat_lower not in item["category_slug"].lower():
                continue
        filtered.append(item)

    # If strict promo/category filter returned nothing, relax promo filter so user gets helpful matches
    if not filtered and wants_promo:
        filtered = [i for i in catalog if not only_available or i["is_available"]]

    if not meaningful_tokens:
        if wants_cheap:
            sorted_items = sorted(filtered, key=lambda x: (not x["is_available"], x["effective_price"]))
        else:
            sorted_items = sorted(
                filtered,
                key=lambda x: (not x["is_available"], not x["is_featured"], -x["sold_count"], x["effective_price"]),
            )
        return [_to_card(i) for i in sorted_items[:limit]]

    scored: list[tuple[float, dict[str, Any]]] = []
    query_lower = query.strip().lower()

    for item in filtered:
        score = 0.0
        name_l = item["name"].lower()
        sku_l = item["sku"].lower()
        cat_l = item["category_name"].lower()
        kw_l = item["keywords"].lower()
        specs_l = item["specs_text"].lower()
        short_l = item["short_description"].lower()
        blob_l = item["search_blob"]

        if query_lower and query_lower == sku_l:
            score += 100.0
        if query_lower and query_lower in name_l:
            score += 40.0

        for tok in meaningful_tokens:
            if tok == sku_l or tok in sku_l:
                score += 18.0
            if tok in name_l:
                score += 14.0
            if tok in cat_l:
                score += 9.0
            if tok in kw_l:
                score += 8.0
            if tok in specs_l:
                score += 6.0
            if tok in short_l:
                score += 5.0
            if tok in blob_l:
                score += 3.0

        if score > 0:
            if item["is_available"]:
                score += 4.0
            if item["is_featured"]:
                score += 1.5
            if item["discount_percent"] > 0:
                score += 1.0
            scored.append((score, item))

    if wants_cheap:
        scored.sort(key=lambda pair: (-round(pair[0], 1), pair[1]["effective_price"]))
    else:
        scored.sort(key=lambda pair: (-pair[0], not pair[1]["is_available"], -pair[1]["sold_count"]))

    return [_to_card(item) for _, item in scored[:limit]]
