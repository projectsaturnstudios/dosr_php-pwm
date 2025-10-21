<?php
/**
 * Basic PWM Usage Example
 * 
 * Demonstrates the core PWM primitives
 * 
 * Usage: sudo php basic_usage.php
 */

use Pwm\Pwm;
use Pwm\Exception;

// Configuration
const PWM_DEVICE = '/sys/class/pwm/pwmchip3/pwm0';

echo "PWM Extension - Basic Usage Example\n";
echo "====================================\n\n";

try {
    // Create PWM instance
    echo "1. Creating PWM instance...\n";
    $pwm = new Pwm(PWM_DEVICE);
    echo "   Device: " . $pwm->getDevicePath() . "\n";
    echo "   ✓ Success\n\n";
    
    // Set frequency
    echo "2. Setting frequency to 1kHz...\n";
    $pwm->setFrequency(1000);
    echo "   Period: " . $pwm->getPeriod() . " ns\n";
    echo "   ✓ Success\n\n";
    
    // Set duty cycle to 25%
    echo "3. Setting duty cycle to 25%...\n";
    $pwm->setDutyCycle(25.0);
    echo "   ✓ Success\n\n";
    
    // Enable PWM
    echo "4. Enabling PWM output...\n";
    $pwm->enable();
    echo "   Enabled: " . ($pwm->isEnabled() ? 'Yes' : 'No') . "\n";
    echo "   ✓ Success\n\n";
    
    // Get status
    echo "5. Getting current status...\n";
    $status = $pwm->getStatus();
    echo "   Enabled: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
    echo "   Period: " . $status['period'] . " ns\n";
    echo "   Duty Cycle: " . $status['dutyCycle'] . " ns\n";
    echo "   Duty Percent: " . round($status['dutyPercent'], 2) . "%\n";
    echo "   Frequency: " . $status['frequencyHz'] . " Hz\n";
    echo "   ✓ Success\n\n";
    
    // Ramp up duty cycle
    echo "6. Ramping duty cycle from 25% to 75%...\n";
    for ($i = 25; $i <= 75; $i += 10) {
        $pwm->setDutyCycle((float)$i);
        echo "   {$i}%\n";
        usleep(500000); // 0.5 seconds
    }
    echo "   ✓ Success\n\n";
    
    // Get final status
    echo "7. Final status...\n";
    $status = $pwm->getStatus();
    echo "   Duty Percent: " . round($status['dutyPercent'], 2) . "%\n";
    echo "   ✓ Success\n\n";
    
    // Disable PWM
    echo "8. Disabling PWM output...\n";
    $pwm->disable();
    echo "   Enabled: " . ($pwm->isEnabled() ? 'Yes' : 'No') . "\n";
    echo "   ✓ Success\n\n";
    
    echo "All operations completed successfully!\n";
    
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
    echo "   Code: " . $e->getCode() . "\n";
    exit(1);
}


