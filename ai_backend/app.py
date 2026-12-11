from __future__ import annotations

from flask import Flask, jsonify, request

from catalog_search import CatalogRepository, search_catalog
from config import Settings
from groq_client import GroqChatClient


def create_app(custom_settings: Settings | None = None) -> Flask:
    app = Flask(__name__)
    settings = custom_settings or Settings.load()
    repo = CatalogRepository(settings)
    groq_client = GroqChatClient(settings)

    @app.get("/health")
    def health():
        catalog_count = 0
        db_source = settings.db_connection
        db_ok = True
        db_error = None
        try:
            ctx = repo.fetch_context()
            catalog_count = len(ctx["catalog"])
            db_source = ctx["source"]
        except Exception as exc:  # noqa: BLE001
            db_ok = False
            db_error = str(exc)

        return jsonify(
            {
                "status": "ok" if db_ok else "degraded",
                "groq_configured": bool(settings.groq_api_key),
                "model": settings.groq_model,
                "db_connection": db_source,
                "db_ok": db_ok,
                "db_error": db_error,
                "catalog_count": catalog_count,
            }
        )

    @app.post("/search")
    def search():
        payload = request.get_json(silent=True) or {}
        query = str(payload.get("query") or "").strip()
        snapshot = payload.get("snapshot")
        ctx = repo.fetch_context(snapshot=snapshot)
        results = search_catalog(
            ctx["catalog"],
            query=query,
            category=payload.get("category"),
            max_price=payload.get("max_price"),
            only_promo=bool(payload.get("only_promo", False)),
            only_available=bool(payload.get("only_available", False)),
            limit=min(int(payload.get("limit") or 6), 12),
        )
        return jsonify({"count": len(results), "products": results, "source": ctx["source"]})

    @app.post("/chat")
    def chat():
        payload = request.get_json(silent=True) or {}
        message = str(payload.get("message") or "").strip()
        if not message:
            return jsonify({"error": "Pesan tidak boleh kosong."}), 422

        history = payload.get("history")
        if not isinstance(history, list):
            history = []

        snapshot = payload.get("snapshot")
        try:
            ctx = repo.fetch_context(snapshot=snapshot)
        except Exception as exc:  # noqa: BLE001
            return jsonify({"error": f"Gagal membaca katalog database: {exc}"}), 500

        try:
            result = groq_client.chat(message, history, ctx)
            return jsonify(result)
        except Exception as exc:  # noqa: BLE001
            return jsonify({"error": str(exc)}), 502

    return app


app = create_app()

if __name__ == "__main__":
    cfg = Settings.load()
    app.run(host=cfg.host, port=cfg.port, debug=False)
