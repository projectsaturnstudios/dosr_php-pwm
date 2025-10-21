# PHP PWM Extension

A Zephir-built PHP extension for controlling PWM (Pulse Width Modulation) devices on Linux systems via the sysfs interface.

## Features

- **Core PWM Primitives**: Clean, minimal API for PWM control
- **Type Safety**: Zephir provides compile-time type checking
- **Performance**: C-level file I/O operations
- **Single Device**: Each instance manages one PWM device
- **Exception Handling**: Custom exception class for proper error handling

## Requirements

- PHP 8.0+
- Zephir 0.17+
- Linux with PWM sysfs support
- Root or proper permissions to access `/sys/class/pwm/`

## Installation

### Building from source

```bash
# Install Zephir (if not already installed)
composer global require phalcon/zephir

# Build the extension
zephir build

# Install (creates pwm.so)
sudo make install

# Enable in php.ini
echo "extension=pwm.so" | sudo tee -a /etc/php/8.x/cli/php.ini
```

## Usage

### Basic Example

```php
<?php

use Pwm\Pwm;
use Pwm\Exception;

try {
    // Create PWM instance for your device
    $fan = new Pwm('/sys/class/pwm/pwmchip3/pwm0');
    
    // Set frequency to 1kHz
    $fan->setFrequency(1000);
    
    // Set duty cycle to 50%
    $fan->setDutyCycle(50.0);
    
    // Enable PWM output
    $fan->enable();
    
    // Get current status
    $status = $fan->getStatus();
    echo "Enabled: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
    echo "Duty Cycle: " . $status['dutyPercent'] . "%\n";
    echo "Frequency: " . $status['frequencyHz'] . " Hz\n";
    
    // Adjust speed
    $fan->setDutyCycle(75.0);
    
    // Disable when done
    $fan->disable();
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . " (Code: " . $e->getCode() . ")\n";
}
```

### Fan Control Example

```php
<?php

use Pwm\Pwm;

class FanController {
    private Pwm $pwm;
    
    public function __construct(string $devicePath) {
        $this->pwm = new Pwm($devicePath);
        $this->pwm->setFrequency(1000); // 1kHz for fans
    }
    
    public function setSpeed(float $percent): void {
        $this->pwm->setDutyCycle($percent);
        $this->pwm->enable();
    }
    
    public function stop(): void {
        $this->pwm->disable();
    }
    
    public function getCPUTemp(): float {
        return (float)file_get_contents('/sys/class/thermal/thermal_zone0/temp') / 1000.0;
    }
    
    public function autoControl(float $targetTemp = 60.0): void {
        $temp = $this->getCPUTemp();
        
        if ($temp > $targetTemp) {
            $speed = min(100, 20 + (($temp - $targetTemp) * 2));
            $this->setSpeed($speed);
            echo "Temp: {$temp}°C, Fan: {$speed}%\n";
        } else {
            $this->stop();
            echo "Temp: {$temp}°C, Fan: OFF\n";
        }
    }
}

// Usage
$fan = new FanController('/sys/class/pwm/pwmchip3/pwm0');
$fan->autoControl();
```

## API Reference

### Pwm\Pwm

#### Constructor

```php
public function __construct(string $devicePath)
```

Creates a new PWM instance for the specified device.

- **Parameters:**
  - `$devicePath` - Path to PWM device (e.g., `/sys/class/pwm/pwmchip3/pwm0`)
- **Throws:** `Pwm\Exception` if device path is invalid

#### setFrequency()

```php
public function setFrequency(int $frequencyHz): bool
```

Sets the PWM frequency in Hertz.

- **Parameters:**
  - `$frequencyHz` - Frequency in Hz (must be > 0)
- **Returns:** `true` on success
- **Throws:** `Pwm\Exception` on error

#### setDutyCycle()

```php
public function setDutyCycle(float $percent): bool
```

Sets the PWM duty cycle as a percentage.

- **Parameters:**
  - `$percent` - Duty cycle (0.0 - 100.0)
- **Returns:** `true` on success
- **Throws:** `Pwm\Exception` on error

#### enable()

```php
public function enable(): bool
```

Enables PWM output.

- **Returns:** `true` on success
- **Throws:** `Pwm\Exception` on error

#### disable()

```php
public function disable(): bool
```

Disables PWM output.

- **Returns:** `true` on success
- **Throws:** `Pwm\Exception` on error

#### getStatus()

```php
public function getStatus(): array
```

Gets current PWM status.

- **Returns:** Array with keys:
  - `enabled` (bool)
  - `period` (int) - Period in nanoseconds
  - `dutyCycle` (int) - Duty cycle in nanoseconds
  - `dutyPercent` (float) - Duty cycle percentage
  - `frequencyHz` (int) - Frequency in Hz

#### getDevicePath()

```php
public function getDevicePath(): string
```

Returns the device path.

#### isEnabled()

```php
public function isEnabled(): bool
```

Returns whether PWM is enabled.

#### getPeriod()

```php
public function getPeriod(): int
```

Returns current period in nanoseconds.

### Pwm\Exception

Custom exception with error code constants:

- `DEVICE_NOT_FOUND` (1001)
- `PERMISSION_DENIED` (1002)
- `INVALID_PARAMETER` (1003)
- `READ_ERROR` (1004)
- `WRITE_ERROR` (1005)
- `DEVICE_PATH_NOT_SET` (1006)

## PWM Device Export

Before using a PWM device, it must be exported. This is typically done once:

```bash
# Export PWM channel 0 on chip 3
echo 0 | sudo tee /sys/class/pwm/pwmchip3/export

# This creates /sys/class/pwm/pwmchip3/pwm0/
```

## Permissions

To use without sudo, create a udev rule:

```bash
# /etc/udev/rules.d/99-pwm.rules
SUBSYSTEM=="pwm", KERNEL=="pwmchip*", ACTION=="add", RUN+="/bin/chgrp -R gpio /sys%p", RUN+="/bin/chmod -R g+w /sys%p"
```

Then reload udev rules:

```bash
sudo udevadm control --reload-rules
sudo udevadm trigger
```

## License

Proprietary - Dept. of Scrapyard Robotics

## Author

Angel Gonzalez


