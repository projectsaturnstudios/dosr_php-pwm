<?php
/**
 * Basic PWM Extension Tests
 *
 * Tests the core functionality of the PWM extension
 * Run: sudo php tests/test_basic.php
 */

// Check if PWM extension is loaded
if (!extension_loaded('pwm')) {
    die("❌ PWM extension is not loaded\n");
}

echo "PWM Extension Tests\n";
echo "===================\n\n";

$passed = 0;
$failed = 0;

function test($name, $callback) {
    global $passed, $failed;
    
    try {
        echo "Testing: {$name}...";
        $callback();
        echo " ✓ PASSED\n";
        $passed++;
        return true;
    } catch (Exception $e) {
        echo " ✗ FAILED\n";
        echo "  Error: {$e->getMessage()}\n";
        echo "  Code: {$e->getCode()}\n";
        $failed++;
        return false;
    }
}

// Test 1: Class exists
test("PWM class exists", function() {
    if (!class_exists('Pwm\Pwm')) {
        throw new Exception("Pwm\Pwm class not found");
    }
});

// Test 2: Exception class exists
test("PWM Exception class exists", function() {
    if (!class_exists('Pwm\Exception')) {
        throw new Exception("Pwm\Exception class not found");
    }
});

// Test 3: Exception constants exist
test("Exception constants are defined", function() {
    $reflection = new ReflectionClass('Pwm\Exception');
    $constants = $reflection->getConstants();
    
    $required = [
        'DEVICE_NOT_FOUND',
        'PERMISSION_DENIED',
        'INVALID_PARAMETER',
        'READ_ERROR',
        'WRITE_ERROR',
        'DEVICE_PATH_NOT_SET'
    ];
    
    foreach ($required as $const) {
        if (!isset($constants[$const])) {
            throw new Exception("Constant {$const} not found");
        }
    }
});

// Test 4: Invalid device path throws exception
test("Invalid device path throws exception", function() {
    try {
        $pwm = new Pwm\Pwm("/invalid/path");
        throw new Exception("Should have thrown exception for invalid path");
    } catch (Pwm\Exception $e) {
        if ($e->getCode() !== Pwm\Exception::DEVICE_NOT_FOUND) {
            throw new Exception("Wrong exception code: " . $e->getCode());
        }
    }
});

// Test 5: Empty device path throws exception
test("Empty device path throws exception", function() {
    try {
        $pwm = new Pwm\Pwm("");
        throw new Exception("Should have thrown exception for empty path");
    } catch (Pwm\Exception $e) {
        if ($e->getCode() !== Pwm\Exception::DEVICE_PATH_NOT_SET) {
            throw new Exception("Wrong exception code: " . $e->getCode());
        }
    }
});

// Test 6: Invalid frequency throws exception
test("Invalid frequency (zero) throws exception", function() {
    // Use /tmp for testing since it exists
    $testDir = "/tmp/pwm_test_" . uniqid();
    mkdir($testDir);
    
    try {
        $pwm = new Pwm\Pwm($testDir);
        
        try {
            $pwm->setFrequency(0);
            rmdir($testDir);
            throw new Exception("Should have thrown exception for zero frequency");
        } catch (Pwm\Exception $e) {
            rmdir($testDir);
            if ($e->getCode() !== Pwm\Exception::INVALID_PARAMETER) {
                throw new Exception("Wrong exception code: " . $e->getCode());
            }
        }
    } catch (Exception $e) {
        if (file_exists($testDir)) {
            rmdir($testDir);
        }
        throw $e;
    }
});

// Test 7: Invalid duty cycle throws exception
test("Invalid duty cycle throws exception", function() {
    $testDir = "/tmp/pwm_test_" . uniqid();
    mkdir($testDir);
    
    try {
        $pwm = new Pwm\Pwm($testDir);
        
        // Test negative value
        try {
            $pwm->setDutyCycle(-10.0);
            rmdir($testDir);
            throw new Exception("Should have thrown exception for negative duty cycle");
        } catch (Pwm\Exception $e) {
            if ($e->getCode() !== Pwm\Exception::INVALID_PARAMETER) {
                rmdir($testDir);
                throw new Exception("Wrong exception code for negative: " . $e->getCode());
            }
        }
        
        // Test value > 100
        try {
            $pwm->setDutyCycle(150.0);
            rmdir($testDir);
            throw new Exception("Should have thrown exception for duty cycle > 100");
        } catch (Pwm\Exception $e) {
            rmdir($testDir);
            if ($e->getCode() !== Pwm\Exception::INVALID_PARAMETER) {
                throw new Exception("Wrong exception code for >100: " . $e->getCode());
            }
        }
    } catch (Exception $e) {
        if (file_exists($testDir)) {
            rmdir($testDir);
        }
        throw $e;
    }
});

// Test 8: Duty cycle before frequency throws exception
test("Setting duty cycle before frequency throws exception", function() {
    $testDir = "/tmp/pwm_test_" . uniqid();
    mkdir($testDir);
    
    try {
        $pwm = new Pwm\Pwm($testDir);
        
        try {
            $pwm->setDutyCycle(50.0);
            rmdir($testDir);
            throw new Exception("Should have thrown exception - period not set");
        } catch (Pwm\Exception $e) {
            rmdir($testDir);
            if ($e->getCode() !== Pwm\Exception::INVALID_PARAMETER) {
                throw new Exception("Wrong exception code: " . $e->getCode());
            }
        }
    } catch (Exception $e) {
        if (file_exists($testDir)) {
            rmdir($testDir);
        }
        throw $e;
    }
});

// Test 9: getDevicePath returns correct path
test("getDevicePath returns correct path", function() {
    $testDir = "/tmp/pwm_test_" . uniqid();
    mkdir($testDir);
    
    try {
        $pwm = new Pwm\Pwm($testDir);
        $path = $pwm->getDevicePath();
        
        rmdir($testDir);
        
        if ($path !== $testDir) {
            throw new Exception("Path mismatch: expected {$testDir}, got {$path}");
        }
    } catch (Exception $e) {
        if (file_exists($testDir)) {
            rmdir($testDir);
        }
        throw $e;
    }
});

// Test 10: getPeriod returns zero initially
test("getPeriod returns zero initially", function() {
    $testDir = "/tmp/pwm_test_" . uniqid();
    mkdir($testDir);
    
    try {
        $pwm = new Pwm\Pwm($testDir);
        $period = $pwm->getPeriod();
        
        rmdir($testDir);
        
        if ($period !== 0) {
            throw new Exception("Period should be 0, got {$period}");
        }
    } catch (Exception $e) {
        if (file_exists($testDir)) {
            rmdir($testDir);
        }
        throw $e;
    }
});

// Test 11: isEnabled returns false initially
test("isEnabled returns false initially", function() {
    $testDir = "/tmp/pwm_test_" . uniqid();
    mkdir($testDir);
    
    try {
        $pwm = new Pwm\Pwm($testDir);
        $enabled = $pwm->isEnabled();
        
        rmdir($testDir);
        
        if ($enabled !== false) {
            throw new Exception("Should be disabled initially");
        }
    } catch (Exception $e) {
        if (file_exists($testDir)) {
            rmdir($testDir);
        }
        throw $e;
    }
});

echo "\n";
echo "===================\n";
echo "Results: {$passed} passed, {$failed} failed\n";
echo "\n";

if ($failed > 0) {
    exit(1);
}

echo "✓ All basic tests passed!\n";
exit(0);


