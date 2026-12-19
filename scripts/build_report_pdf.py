"""Render a Markdown report to PDF with headless Chrome/Edge.

Usage: python scripts/build_report_pdf.py docs/reports/capstone-devops-report.md out.pdf
"""
import pathlib
import shutil
import subprocess
import sys

import markdown

src = pathlib.Path(sys.argv[1]).resolve()
out = pathlib.Path(sys.argv[2]).resolve()
body = markdown.markdown(src.read_text(encoding="utf-8"), extensions=["tables", "fenced_code", "sane_lists"])
html = f"""<!DOCTYPE html><html><head><meta charset="utf-8"><base href="{src.parent.as_uri()}/">
<style>
@page {{ size: A4; margin: 16mm 14mm; }}
body {{ font-family: Calibri, "Segoe UI", Arial, sans-serif; font-size: 10.5pt; line-height: 1.45; color: #1f2937; }}
h1 {{ font-size: 19pt; color: #1e3a5f; border-bottom: 3px solid #0f766e; padding-bottom: 6px; margin-top: 0; }}
h2 {{ font-size: 14pt; color: #1e3a5f; border-bottom: 1px solid #0f766e; padding-bottom: 3px; margin-top: 20px; }}
h3 {{ font-size: 12pt; color: #0f766e; margin-top: 14px; }}
blockquote {{ margin: 0 0 10px; padding: 6px 12px; background: #f1f5f9; border-left: 4px solid #1e3a5f; color: #334155; }}
table {{ border-collapse: collapse; width: 100%; margin: 8px 0 12px; font-size: 9pt; page-break-inside: auto; }}
th {{ background: #1e3a5f; color: #fff; text-align: left; padding: 5px 6px; }}
td {{ border: 1px solid #cbd5e1; padding: 4px 6px; vertical-align: top; }}
tr:nth-child(even) td {{ background: #f8fafc; }}
code {{ font-family: Consolas, monospace; font-size: 8.6pt; background: #f1f5f9; padding: 0 3px; border-radius: 3px; }}
pre {{ background: #0f172a; color: #e2e8f0; padding: 9px 11px; border-radius: 5px; font-size: 7.8pt; line-height: 1.35;
       white-space: pre-wrap; word-break: break-word; page-break-inside: avoid; }}
pre code {{ background: none; color: inherit; padding: 0; font-size: inherit; }}
img {{ max-width: 100%; border: 1px solid #cbd5e1; margin: 6px 0; page-break-inside: avoid; }}
a {{ color: #0f5f8f; text-decoration: none; }}
</style></head><body>{body}</body></html>"""
tmp = src.with_suffix(".print.html")
tmp.write_text(html, encoding="utf-8")
browser = next(p for p in [r"C:\Program Files\Google\Chrome\Application\chrome.exe",
                           r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe",
                           shutil.which("chromium") or "", shutil.which("google-chrome") or ""] if p and pathlib.Path(p).exists())
subprocess.run([browser, "--headless=new", "--disable-gpu", "--no-pdf-header-footer", "--allow-file-access-from-files",
                f"--print-to-pdf={out}", tmp.as_uri()], check=True, timeout=120)
tmp.unlink()
print("wrote", out)
