sudo su
htop
cd /var/www/AppRNP
php artisan config:clear
php artisan cache:clear
sudo rm -rf /tmp/*
sudo mkdir -p /tmp
sudo chown root:root /tmp
sudo chmod 1777 /tmp
ls -ld /tmp
sudo rm -rf /tmp/*
sudo rm -rf /var/tmp/*
sudo yum clean all
find / -type f -size +100M 2>/dev/null
htop
lsblk
sudo su
