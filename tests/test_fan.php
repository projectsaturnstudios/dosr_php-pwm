<?php
/**
 * Fan Control Integration Test
 *
 * Tests the PWM extension with the actual fan hardware
 * This requires root permissions and the PWM device to be exported
 *
 * Usage: sudo php tests/test_fan.php
 */

// Configuration
const FAN_DEVICE = '/sys/class/pwm/pwmchip3/pwm0';
const TEST_FREQUENCY = 1000; // 1kHz

// Check if PWM extension is loaded
if (!extension_loaded('pwm')) {
    die("❌ PWM extension is not loaded\n");
}

echo "PWM Fan Integration Test\n";
echo "========================\n\n";

// Check if device exists
if (!file_exists(FAN_DEVICE)) {
    die("❌ PWM device not found: " . FAN_DEVICE . "\n" .
        "   Export it first: echo 0 | sudo tee /sys/class/pwm/pwmchip3/export\n");
}

$passed = 0;
$failed = 0;

function test($name, $callback) {
    global $passed, $failed;
    
    try {
        echo "Testing: {$name}...\n";
        $callback();
        echo "  ✓ PASSED\n\n";
        $passed++;
        return true;
    } catch (Exception $e) {
        echo "  ✗ FAILED\n";
        echo "  Error: {$e->getMessage()}\n";
        echo "  Code: {$e->getCode()}\n\n";
        $failed++;
        return false;
    }
}

// Test 1: Create PWM instance
echo "Test 1: Creating PWM instance\n";
try {
    $pwm = new Pwm\Pwm(FAN_DEVICE);
    echo "  Device: " . $pwm->getDevicePath() . "\n";
    echo "  ✓ PWM instance created\n\n";
    $passed++;
} catch (Exception $e) {
    echo "  ✗ Failed to create PWM instance\n";
    echo "  Error: {$e->getMessage()}\n\n";
    exit(1);
}

// Test 2: Set frequency
test("Set frequency to " . TEST_FREQUENCY . " Hz", function() use ($pwm) {
    $result = $pwm->setFrequency(TEST_FREQUENCY);
    if (!$result) {
        throw new Exception("setFrequency returned false");
    }
    
    $period = $pwm->getPeriod();
    $expectedPeriod = 1000000000 / TEST_FREQUENCY;
    
    echo "  Period set to: {$period} ns (expected: {$expectedPeriod} ns)\n";
    
    if ($period !== $expectedPeriod) {
        throw new Exception("Period mismatch");
    }
});

// Test 3: Set duty cycle to 25%
test("Set duty cycle to 25%", function() use ($pwm) {
    $result = $pwm->setDutyCycle(25.0);
    if (!$result) {
        throw new Exception("setDutyCycle returned false");
    }
    echo "  Duty cycle set to 25%\n";
});

// Test 4: Enable PWM
test("Enable PWM output", function() use ($pwm) {
    $result = $pwm->enable();
    if (!$result) {
        throw new Exception("enable returned false");
    }
    
    if (!$pwm->isEnabled()) {
        throw new Exception("isEnabled() returned false after enabling");
    }
    
    echo "  PWM enabled\n";
});

// Test 5: Get status
test("Get PWM status", function() use ($pwm) {
    $status = $pwm->getStatus();
    
    echo "  Status:\n";
    echo "    Enabled: " . ($status['enabled'] ? 'Yes' : 'No') . "\n";
    echo "    Period: {$status['period']} ns\n";
    echo "    Duty Cycle: {$status['dutyCycle']} ns\n";
    echo "    Duty Percent: " . round($status['dutyPercent'], 2) . "%\n";
    echo "    Frequency: {$status['frequencyHz']} Hz\n";
    
    if (!$status['enabled']) {
        throw new Exception("Status shows not enabled");
    }
    
    if (abs($status['dutyPercent'] - 25.0) > 1.0) {
        throw new Exception("Duty percent mismatch: expected ~25%, got " . $status['dutyPercent'] . "%");
    }
});

// Test 6: Ramp up duty cycle
test("Ramp duty cycle 25% -> 75%", function() use ($pwm) {
    echo "  Ramping:";
    for ($i = 30; $i <= 75; $i += 15) {
        $pwm->setDutyCycle((float)$i);
        echo " {$i}%";
        usleep(200000); // 0.2 seconds
    }
    echo "\n";
    
    $status = $pwm->getStatus();
    if (abs($status['dutyPercent'] - 75.0) > 1.0) {
        throw new Exception("Final duty percent mismatch");
    }
});

// Test 7: Disable PWM
test("Disable PWM output", function() use ($pwm) {
    $result = $pwm->disable();
    if (!$result) {
        throw new Exception("disable returned false");
    }
    
    if ($pwm->isEnabled()) {
        throw new Exception("isEnabled() returned true after disabling");
    }
    
    echo "  PWM disabled\n";
});

// Test 8: Re-enable at different speed
test("Re-enable at 50%", function() use ($pwm) {
    $pwm->setDutyCycle(50.0);
    $pwm->enable();
    
    $status = $pwm->getStatus();
    
    if (!$status['enabled']) {
        throw new Exception("Failed to re-enable");
    }
    
    if (abs($status['dutyPercent'] - 50.0) > 1.0) {
        throw new Exception("Duty cycle mismatch after re-enable");
    }
    
    echo "  Re-enabled at 50%\n";
});

// Test 9: Stop fan
test("Stop fan", function() use ($pwm) {
    $pwm->disable();
    echo "  Fan stopped\n";
});

echo "========================\n";
echo "Results: {$passed} passed, {$failed} failed\n\n";

if ($failed > 0) {
    echo "❌ Some tests failed\n";
    exit(1);
}

echo "✓ All integration tests passed!\n";
echo "\nNote: Fan should be stopped now\n";
exit(0);


