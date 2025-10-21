# Building PHP PWM Extension

Quick guide to building the PWM extension from source on Jetson or Raspberry Pi.

## Prerequisites

```bash
# Install required packages
sudo apt-get update
sudo apt-get install -y \
    git \
    gcc \
    make \
    re2c \
    php \
    php-dev \
    libpcre3-dev \
    build-essential
```

## Install Zephir

```bash
# Install via Composer
composer global require phalcon/zephir

# Add to PATH if needed
echo 'export PATH="$HOME/.config/composer/vendor/bin:$PATH"' >> ~/.bashrc
source ~/.bashrc
```

## Install Zephir Parser Extension

```bash
cd /tmp
git clone https://github.com/zephir-lang/php-zephir-parser.git
cd php-zephir-parser
phpize
./configure
make
sudo make install

# Enable the extension
echo "extension=zephir_parser.so" | sudo tee /etc/php/8.3/cli/conf.d/30-zephir_parser.ini

# Verify
php -m | grep zephir_parser
```

## Build PWM Extension

```bash
cd /path/to/php-pwm

# Build and install
zephir build

# The extension will be installed to /usr/lib/php/[version]/pwm.so

# Enable it
echo "extension=pwm.so" | sudo tee /etc/php/8.3/cli/conf.d/30-pwm.ini

# Verify
php -m | grep pwm
```

## Export PWM Device

Before using the extension, export the PWM channel:

```bash
# For GPIO pin 32 on Jetson (pwmchip3, channel 0)
echo 0 | sudo tee /sys/class/pwm/pwmchip3/export

# Verify
ls -la /sys/class/pwm/pwmchip3/pwm0
```

## Test Installation

```bash
# Run basic tests
php tests/test_basic.php

# Test with fan hardware (requires root)
sudo php tests/test_fan.php

# Try the examples
sudo php examples/fan_control.php set 50
sudo php examples/fan_control.php status
sudo php examples/fan_control.php stop
```

## Clean Build

To rebuild from scratch:

```bash
zephir fullclean
zephir build
```

## Troubleshooting

### Extension not loading

Check the PHP extension directory:
```bash
php -i | grep extension_dir
```

Manually copy if needed:
```bash
sudo cp ext/modules/pwm.so /usr/lib/php/8.3/20230831/
```

### Permission denied

Ensure proper permissions on PWM device or run with sudo:
```bash
sudo php your_script.php
```

### Device not found

Make sure PWM is exported first:
```bash
ls /sys/class/pwm/pwmchip3/
echo 0 | sudo tee /sys/class/pwm/pwmchip3/export
```


