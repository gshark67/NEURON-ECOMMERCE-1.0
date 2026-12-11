from __future__ import annotations

import os
from dataclasses import dataclass
from pathlib import Path


BASE_DIR = Path(__file__).resolve().parent.parent


def load_dotenv_file(env_path: Path) -> dict[str, str]:
    """Parse a .env file without external dependencies."""
    values: dict[str, str] = {}
    if not env_path.is_file():
        return values

    for raw_line in env_path.read_text(encoding="utf-8").splitlines():
        line = raw_line.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue

        key, val = line.split("=", 1)
        key = key.strip()
        val = val.strip()

        if len(val) >= 2 and ((val[0] == '"' and val[-1] == '"') or (val[0] == "'" and val[-1] == "'")):
            val = val[1:-1]

        values[key] = val

    return values


@dataclass(frozen=True)
class Settings:
    app_name: str
    groq_api_key: str
    groq_model: str
    groq_base_url: str
    db_connection: str
    db_host: str
    db_port: int
    db_database: str
    db_username: str
    db_password: str
    host: str
    port: int

    @classmethod
    def load(cls, env_file: Path | None = None) -> Settings:
        dotenv = load_dotenv_file(env_file or (BASE_DIR / ".env"))

        def get(key: str, default: str = "") -> str:
            return os.environ.get(key, dotenv.get(key, default))

        port_raw = get("AI_BACKEND_PORT", "8001")
        db_port_raw = get("DB_PORT", "3306")

        return cls(
            app_name=get("APP_NAME", "NEURON SHOP"),
            groq_api_key=get("GROQ_API_KEY", ""),
            groq_model=get("GROQ_MODEL", "llama-3.3-70b-versatile"),
            groq_base_url=get("GROQ_BASE_URL", "https://api.groq.com/openai/v1"),
            db_connection=get("DB_CONNECTION", "mysql").lower(),
            db_host=get("DB_HOST", "127.0.0.1"),
            db_port=int(db_port_raw) if db_port_raw.isdigit() else 3306,
            db_database=get("DB_DATABASE", "neuronshop"),
            db_username=get("DB_USERNAME", "root"),
            db_password=get("DB_PASSWORD", ""),
            host=get("AI_BACKEND_HOST", "127.0.0.1"),
            port=int(port_raw) if port_raw.isdigit() else 8001,
        )
