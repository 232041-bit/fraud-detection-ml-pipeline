from pathlib import Path


def test_source_files_exist():
    root = Path(__file__).resolve().parents[2]
    assert (root / "ml-service/app.py").exists()
    assert (root / "frontend/package.json").exists()
    assert (root / "backend-php/composer.json").exists()
    assert (root / "README.md").exists()
