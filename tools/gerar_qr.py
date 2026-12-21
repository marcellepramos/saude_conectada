"""Gera o QR Code da pré-triagem. Uso: python tools/gerar_qr.py https://SEU-DOMINIO/triagem.php"""
import sys, qrcode
url = sys.argv[1] if len(sys.argv) > 1 else "https://pluviatech.com.br/triagem.php"
img = qrcode.make(url, box_size=8, border=2)
img.save("assets/qr-triagem.png")
print("QR gerado para:", url)
