#!/bin/bash

echo "=== Instalación de wkhtmltopdf para Oracle Linux 9 ==="

# Cambiar a /tmp
cd /tmp || exit

echo "1️⃣ Instalando dependencias necesarias..."
sudo dnf install -y libpng libjpeg-turbo libX11 libXext libXrender fontconfig freetype

echo "2️⃣ Descargando paquete wkhtmltopdf 0.12.6 para AlmaLinux 9..."
wget https://github.com/wkhtmltopdf/packaging/releases/download/0.12.6-1/wkhtmltox-0.12.6-1.almalinux9.x86_64.rpm

echo "3️⃣ Instalando wkhtmltopdf..."
sudo dnf localinstall -y wkhtmltox-0.12.6-1.almalinux9.x86_64.rpm

echo "4️⃣ Creando enlace simbólico para acceso global..."
if [ ! -f /usr/bin/wkhtmltopdf ]; then
    sudo ln -s /usr/local/bin/wkhtmltopdf /usr/bin/wkhtmltopdf
fi

echo "5️⃣ Verificando instalación..."
wkhtmltopdf --version

echo "6️⃣ Probando conversión de ejemplo..."
wkhtmltopdf https://google.com /tmp/prueba.pdf

if [ -f /tmp/prueba.pdf ]; then
    echo "✅ Instalación exitosa. Archivo generado en /tmp/prueba.pdf"
else
    echo "⚠ Instalación completada, pero no se pudo generar el PDF de prueba."
fi

echo "=== Proceso finalizado ==="
