from __future__ import annotations

import json
import sys
from pathlib import Path
from unittest.mock import MagicMock, patch

sys.path.insert(0, str(Path(__file__).resolve().parent))

from app import create_app
from catalog_search import search_catalog
from config import Settings


SAMPLE_SNAPSHOT = {
    "store_settings": {
        "store_name": "NEURON SHOP",
        "store_tagline": "Toko Komponen Elektronika & IoT",
    },
    "coupons": [
        {"code": "NEURON10", "type": "percent", "value": 10, "min_order": 150000}
    ],
    "catalog": [
        {
            "id": 1,
            "product_id": 13,
            "category_id": 1,
            "category_name": "Micro Controller/IOT",
            "category_slug": "micro-controller-iot",
            "sku": "ESP-S3-N16R8",
            "name": "Esp32-S3 N16R8",
            "slug": "esp32-s3-n16r8",
            "product_url": "/product/esp32-s3-n16r8",
            "image_url": "/storage/products/esp32.webp",
            "badge": "HOT!",
            "price": 120000,
            "sale_price": 99000,
            "effective_price": 99000,
            "formatted_price": "Rp 99.000",
            "original_formatted_price": "Rp 120.000",
            "discount_percent": 18,
            "stock": 15,
            "is_available": 1,
            "is_active": 1,
            "is_featured": 1,
            "sold_count": 20,
            "short_description": "Board mikrokontroler Wi-Fi & BLE 16MB Flash 8MB PSRAM.",
            "specs_text": "MCU: ESP32-S3 | Flash: 16MB | PSRAM: 8MB",
            "specs_json": {"MCU": "ESP32-S3"},
            "keywords": "esp32 s3 wifi bluetooth iot microcontroller n16r8",
            "use_cases": "Smart Home, AIoT, Robotics",
            "search_blob": "esp32-s3 n16r8 esp-s3-n16r8 micro controller iot wifi ble 16mb flash 8mb psram",
        },
        {
            "id": 2,
            "product_id": 14,
            "category_id": 2,
            "category_name": "Sensor Module",
            "category_slug": "sensor-module",
            "sku": "SNR-SH-1",
            "name": "DHT11 Sensor Suhu kelembaban dht-11",
            "slug": "dht11-sensor-suhu-kelembaban",
            "product_url": "/product/dht11-sensor-suhu-kelembaban",
            "image_url": "/storage/products/dht11.webp",
            "badge": None,
            "price": 18000,
            "sale_price": None,
            "effective_price": 18000,
            "formatted_price": "Rp 18.000",
            "original_formatted_price": None,
            "discount_percent": 0,
            "stock": 30,
            "is_available": 1,
            "is_active": 1,
            "is_featured": 0,
            "sold_count": 40,
            "short_description": "Sensor digital pengukur suhu dan kelembaban udara.",
            "specs_text": "Tegangan: 3.3V-5V | Output: Digital",
            "specs_json": {"Tegangan": "3.3V-5V"},
            "keywords": "dht11 sensor suhu kelembaban temperature humidity",
            "use_cases": "Weather station, Greenhouse",
            "search_blob": "dht11 sensor suhu kelembaban snr-sh-1 temperature humidity",
        },
    ],
}


def test_search_catalog_synonyms_and_ranking():
    from catalog_search import _normalize_row

    catalog = [_normalize_row(r) for r in SAMPLE_SNAPSHOT["catalog"]]
    results = search_catalog(catalog, "sensor temperatur ruangan")
    assert len(results) >= 1
    assert results[0]["sku"] == "SNR-SH-1"

    wifi_results = search_catalog(catalog, "mikrokontroler wifi")
    assert len(wifi_results) >= 1
    assert wifi_results[0]["sku"] == "ESP-S3-N16R8"


def test_flask_endpoints_with_mocked_groq():
    settings = Settings(
        app_name="NEURON SHOP",
        groq_api_key="test-key",
        groq_model="llama-3.3-70b-versatile",
        groq_base_url="https://api.groq.com/openai/v1",
        db_connection="sqlite",
        db_host="127.0.0.1",
        db_port=3306,
        db_database=":memory:",
        db_username="",
        db_password="",
        host="127.0.0.1",
        port=8001,
    )
    app = create_app(settings)
    client = app.test_client()

    search_resp = client.post("/search", json={"query": "suhu", "snapshot": SAMPLE_SNAPSHOT})
    assert search_resp.status_code == 200
    assert search_resp.get_json()["products"][0]["sku"] == "SNR-SH-1"

    mock_tool_response = MagicMock()
    mock_tool_response.status_code = 200
    mock_tool_response.json.return_value = {
        "choices": [
            {
                "message": {
                    "content": "",
                    "tool_calls": [
                        {
                            "id": "call_1",
                            "type": "function",
                            "function": {
                                "name": "search_catalog",
                                "arguments": json.dumps({"query": "esp32 wifi"}),
                            },
                        }
                    ],
                }
            }
        ]
    }

    mock_final_response = MagicMock()
    mock_final_response.status_code = 200
    mock_final_response.json.return_value = {
        "choices": [
            {
                "message": {
                    "content": json.dumps(
                        {
                            "reply": "Untuk proyek IoT dengan Wi-Fi dan BLE, saya rekomendasikan Esp32-S3 N16R8.",
                            "product_ids": [13],
                        }
                    )
                }
            }
        ]
    }

    with patch("groq_client.httpx.Client") as mock_client_cls:
        instance = mock_client_cls.return_value.__enter__.return_value
        instance.post.side_effect = [mock_tool_response, mock_final_response]

        chat_resp = client.post(
            "/chat",
            json={
                "message": "Ada mikrokontroler wifi?",
                "history": [],
                "snapshot": SAMPLE_SNAPSHOT,
            },
        )

    assert chat_resp.status_code == 200
    data = chat_resp.get_json()
    assert "Esp32-S3" in data["reply"]
    assert len(data["products"]) == 1
    assert data["products"][0]["image_url"] == "/storage/products/esp32.webp"
    assert data["products"][0]["product_url"] == "/product/esp32-s3-n16r8"


def test_model_not_found_triggers_automatic_model_discovery():
    settings = Settings(
        app_name="NEURON SHOP",
        groq_api_key="test-key",
        groq_model="unavailable-model",
        groq_base_url="https://api.groq.com/openai/v1",
        db_connection="sqlite",
        db_host="127.0.0.1",
        db_port=3306,
        db_database=":memory:",
        db_username="",
        db_password="",
        host="127.0.0.1",
        port=8001,
    )
    app = create_app(settings)
    client = app.test_client()

    not_found_resp = MagicMock()
    not_found_resp.status_code = 404
    not_found_resp.text = '{"error":{"code":"model_not_found"}}'

    models_resp = MagicMock()
    models_resp.status_code = 200
    models_resp.json.return_value = {
        "data": [{"id": "whisper-large-v3"}, {"id": "llama-3.1-8b-instant"}]
    }

    ok_resp = MagicMock()
    ok_resp.status_code = 200
    ok_resp.json.return_value = {
        "choices": [
            {
                "message": {
                    "content": json.dumps({"reply": "Tersedia DHT11 Sensor Suhu.", "product_ids": [14]})
                }
            }
        ]
    }

    with patch("groq_client.httpx.Client") as mock_client_cls:
        instance = mock_client_cls.return_value.__enter__.return_value
        instance.post.side_effect = [not_found_resp, ok_resp]
        instance.get.return_value = models_resp

        resp = client.post("/chat", json={"message": "Cari sensor suhu", "snapshot": SAMPLE_SNAPSHOT})

    assert resp.status_code == 200
    data = resp.get_json()
    assert data["model"] == "llama-3.1-8b-instant"
    assert data["products"][0]["sku"] == "SNR-SH-1"
