<?php
/**
 * Fan Control Example
 * 
 * Demonstrates using the PWM extension to control a fan
 * 
 * Usage: sudo php fan_control.php <command> [args]
 * 
 * Commands:
 *   set <speed>  - Set fan speed (0-100)
 *   stop         - Stop the fan
 *   status       - Show current status
 *   monitor      - Auto-adjust fan based on temperature
 */

use Pwm\Pwm;
use Pwm\Exception;

// Fan configuration
const FAN_DEVICE = '/sys/class/pwm/pwmchip3/pwm0';
const FAN_FREQUENCY = 1000; // 1kHz
const TARGET_TEMP = 60.0;   // Target temperature in Celsius
const MIN_SPEED = 20;       // Minimum fan speed percentage
const MAX_SPEED = 100;      // Maximum fan speed percentage

class FanController {
    private Pwm $pwm;
    
    public function __construct(string $devicePath) {
        try {
            $this->pwm = new Pwm($devicePath);
            $this->pwm->setFrequency(FAN_FREQUENCY);
            echo "✓ Fan controller initialized\n";
        } catch (Exception $e) {
            echo "✗ Failed to initialize: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    public function setSpeed(float $percent): void {
        try {
            $percent = max(0, min(100, $percent));
            
            if ($percent > 0) {
                $this->pwm->setDutyCycle($percent);
                $this->pwm->enable();
                echo "Fan speed set to {$percent}%\n";
            } else {
                $this->stop();
            }
        } catch (Exception $e) {
            echo "Error setting speed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    public function stop(): void {
        try {
            $this->pwm->disable();
            echo "Fan stopped\n";
        } catch (Exception $e) {
            echo "Error stopping fan: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    public function getStatus(): array {
        try {
            $status = $this->pwm->getStatus();
            return $status;
        } catch (Exception $e) {
            echo "Error getting status: " . $e->getMessage() . "\n";
            throw $e;
        }
    }
    
    public function displayStatus(): void {
        $status = $this->getStatus();
        
        echo "Fan Status:\n";
        echo "  Enabled: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
        echo "  Speed: " . round($status['dutyPercent'], 1) . "%\n";
        echo "  Frequency: " . $status['frequencyHz'] . " Hz\n";
        echo "  Temperature: " . round($this->getCPUTemp(), 1) . "°C\n";
    }
    
    public function getCPUTemp(): float {
        $temp = @file_get_contents('/sys/class/thermal/thermal_zone0/temp');
        return $temp !== false ? (float)$temp / 1000.0 : 0.0;
    }
    
    public function autoControl(): void {
        $temp = $this->getCPUTemp();
        
        if ($temp > TARGET_TEMP) {
            $tempDiff = $temp - TARGET_TEMP;
            $speed = min(MAX_SPEED, MIN_SPEED + ($tempDiff * 2));
            $this->setSpeed($speed);
            echo "Temp: " . round($temp, 1) . "°C, Fan: " . round($speed, 1) . "%\n";
        } else {
            $this->stop();
            echo "Temp: " . round($temp, 1) . "°C, Fan: OFF\n";
        }
    }
    
    public function monitor(int $intervalSeconds = 5): void {
        echo "Starting temperature monitoring...\n";
        echo "Target temperature: " . TARGET_TEMP . "°C\n";
        echo "Press Ctrl+C to stop\n\n";
        
        while (true) {
            $this->autoControl();
            sleep($intervalSeconds);
        }
    }
}

// Command line interface
if ($argc < 2) {
    echo "Fan Control using PWM Extension\n";
    echo "Usage: sudo php fan_control.php <command> [args]\n\n";
    echo "Commands:\n";
    echo "  set <speed>  - Set fan speed (0-100)\n";
    echo "  stop         - Stop the fan\n";
    echo "  status       - Show current status\n";
    echo "  monitor      - Auto-adjust fan based on temperature\n\n";
    echo "Examples:\n";
    echo "  sudo php fan_control.php set 50\n";
    echo "  sudo php fan_control.php stop\n";
    echo "  sudo php fan_control.php status\n";
    echo "  sudo php fan_control.php monitor\n";
    exit(1);
}

$command = strtolower($argv[1]);

try {
    $fan = new FanController(FAN_DEVICE);
    
    switch ($command) {
        case 'set':
            if ($argc != 3) {
                echo "Usage: sudo php fan_control.php set <speed>\n";
                exit(1);
            }
            
            $speed = (float)$argv[2];
            if ($speed < 0 || $speed > 100) {
                echo "Error: Speed must be between 0 and 100\n";
                exit(1);
            }
            
            $fan->setSpeed($speed);
            break;
        
        case 'stop':
            $fan->stop();
            break;
        
        case 'status':
            $fan->displayStatus();
            break;
        
        case 'monitor':
            $fan->monitor();
            break;
        
        default:
            echo "Unknown command: {$command}\n";
            exit(1);
    }
    
} catch (Exception $e) {
    echo "Fatal error: " . $e->getMessage() . "\n";
    exit(1);
}


