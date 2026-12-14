# =============================================================================
# Archivo: monitor.sh
# Autor: José Roberto Brid López
# Fecha de creación: 2025-11-14
#
# Descripción:
# Este script crea una sesión en tmux y muestra un panel de monitoreo dividido en:
#   - htop: Monitoreo de CPU, memoria y procesos
#   - glances: Vista global del sistema (CPU, RAM, disco, red)
#   - nload: Tráfico de red en tiempo real
#   - iotop: Actividad de disco e I/O en tiempo real
#
# El script organiza todos estos paneles dentro de una sola sesión tmux y
# permite al administrador observar rápidamente la salud general del sistema.
# =============================================================================

#!/bin/bash

SESSION_NAME="monitor"

# Verificar que tmux esté instalado
if ! command -v tmux &> /dev/null; then
    echo "tmux no está instalado. Instálalo con: sudo dnf install tmux -y"
    exit 1
fi

# Verificar herramientas de monitoreo
for tool in htop glances nload iotop; do
    if ! command -v $tool &> /dev/null; then
        echo "Error: $tool no está instalado."
        echo "Instala con: sudo dnf install $tool -y"
        exit 1
    fi
done

# Cerrar sesión existente antes de crear nueva
if tmux has-session -t $SESSION_NAME 2>/dev/null; then
    echo "Cerrando sesión existente '$SESSION_NAME'..."
    tmux kill-session -t $SESSION_NAME
    sleep 1  # Pequeña pausa para asegurar cierre
fi

# Crear sesión vacía
tmux new-session -d -s $SESSION_NAME

# Panel superior
tmux send-keys "htop" C-m
tmux split-window -h
tmux send-keys "sudo iotop -o" C-m
tmux split-window -h
tmux send-keys "nload" C-m
tmux split-window -h
tmux send-keys "sudo iftop -P" C-m

# Panel inferior
tmux split-window -v
tmux send-keys "glances" C-m

tmux select-layout tiled
tmux attach-session -t $SESSION_NAME
