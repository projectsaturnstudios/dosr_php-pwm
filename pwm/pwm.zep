/**
 * PWM Hardware Control
 *
 * Core class for controlling PWM devices via Linux sysfs interface.
 * Each instance manages a single PWM device.
 *
 * Example:
 *   $pwm = new Pwm\Pwm("/sys/class/pwm/pwmchip3/pwm0");
 *   $pwm->setFrequency(1000);  // 1kHz
 *   $pwm->setDutyCycle(50.0);  // 50%
 *   $pwm->enable();
 *
 * @package PWM
 * @author Angel Gonzalez
 */

namespace Pwm;

class Pwm
{
    /**
     * Device path (e.g., /sys/class/pwm/pwmchip3/pwm0)
     */
    protected devicePath = "";
    
    /**
     * Current PWM period in nanoseconds
     */
    protected periodNs = 0;
    
    /**
     * Whether PWM is currently enabled
     */
    protected enabled = false;
    
    /**
     * Constructor
     *
     * @param string devicePath Path to PWM device (e.g., /sys/class/pwm/pwmchip3/pwm0)
     * @throws Pwm\Exception if device path is invalid or not accessible
     */
    public function __construct(string devicePath)
    {
        let this->devicePath = devicePath;
        this->validatePath();
    }
    
    /**
     * Set PWM frequency in Hz
     *
     * @param int frequencyHz Frequency in Hertz (e.g., 1000 for 1kHz)
     * @return bool True on success
     * @throws Pwm\Exception on write error
     */
    public function setFrequency(int frequencyHz) -> bool
    {
        var periodNs, periodStr;
        
        if frequencyHz <= 0 {
            throw new Exception("Frequency must be greater than 0", Exception::INVALID_PARAMETER);
        }
        
        let periodNs = 1000000000 / frequencyHz;
        let this->periodNs = periodNs;
        let periodStr = periodNs . "";
        
        return this->writeFile("period", periodStr);
    }
    
    /**
     * Set PWM duty cycle as percentage
     *
     * @param float percent Duty cycle percentage (0.0 - 100.0)
     * @return bool True on success
     * @throws Pwm\Exception on write error or invalid parameter
     */
    public function setDutyCycle(float percent) -> bool
    {
        var dutyNs, dutyStr;
        
        if percent < 0.0 || percent > 100.0 {
            throw new Exception("Duty cycle must be between 0 and 100", Exception::INVALID_PARAMETER);
        }
        
        if this->periodNs == 0 {
            throw new Exception("Period not set. Call setFrequency() first", Exception::INVALID_PARAMETER);
        }
        
        let dutyNs = (int)((this->periodNs * percent) / 100.0);
        let dutyStr = dutyNs . "";
        
        return this->writeFile("duty_cycle", dutyStr);
    }
    
    /**
     * Enable PWM output
     *
     * @return bool True on success
     * @throws Pwm\Exception on write error
     */
    public function enable() -> bool
    {
        var result;
        let result = this->writeFile("enable", "1");
        
        if result {
            let this->enabled = true;
        }
        
        return result;
    }
    
    /**
     * Disable PWM output
     *
     * @return bool True on success
     * @throws Pwm\Exception on write error
     */
    public function disable() -> bool
    {
        var result;
        let result = this->writeFile("enable", "0");
        
        if result {
            let this->enabled = false;
        }
        
        return result;
    }
    
    /**
     * Get current PWM status
     *
     * @return array Associative array with enabled, period, dutyCycle, and dutyPercent
     * @throws Pwm\Exception on read error
     */
    public function getStatus() -> array
    {
        var enabledStr, periodStr, dutyCycleStr, period, dutyCycle, dutyPercent;
        
        let dutyPercent = 0.0;
        let enabledStr = this->readFile("enable");
        let periodStr = this->readFile("period");
        let dutyCycleStr = this->readFile("duty_cycle");
        
        let period = (int)periodStr;
        let dutyCycle = (int)dutyCycleStr;
        
        if period > 0 {
            let dutyPercent = ((float)dutyCycle / (float)period) * 100.0;
        }
        
        return [
            "enabled": enabledStr == "1",
            "period": period,
            "dutyCycle": dutyCycle,
            "dutyPercent": dutyPercent,
            "frequencyHz": period > 0 ? 1000000000 / period : 0
        ];
    }
    
    /**
     * Get the device path
     *
     * @return string Device path
     */
    public function getDevicePath() -> string
    {
        return this->devicePath;
    }
    
    /**
     * Check if PWM is enabled
     *
     * @return bool True if enabled
     */
    public function isEnabled() -> bool
    {
        return this->enabled;
    }
    
    /**
     * Get current period in nanoseconds
     *
     * @return int Period in nanoseconds
     */
    public function getPeriod() -> int
    {
        return this->periodNs;
    }
    
    /**
     * Validate device path exists and is accessible
     *
     * @throws Pwm\Exception if path is invalid
     */
    protected function validatePath() -> void
    {
        if empty(this->devicePath) {
            throw new Exception("Device path cannot be empty", Exception::DEVICE_PATH_NOT_SET);
        }
        
        if !file_exists(this->devicePath) {
            throw new Exception("Device path does not exist: " . this->devicePath, Exception::DEVICE_NOT_FOUND);
        }
        
        if !is_dir(this->devicePath) {
            throw new Exception("Device path is not a directory: " . this->devicePath, Exception::DEVICE_NOT_FOUND);
        }
    }
    
    /**
     * Write value to a device file
     *
     * @param string filename File name (e.g., "enable", "period")
     * @param string value Value to write
     * @return bool True on success
     * @throws Pwm\Exception on error
     */
    protected function writeFile(string filename, string value) -> bool
    {
        var filePath, result;
        
        let filePath = this->devicePath . "/" . filename;
        
        if !file_exists(filePath) {
            throw new Exception("File does not exist: " . filePath, Exception::DEVICE_NOT_FOUND);
        }
        
        let result = file_put_contents(filePath, value);
        
        if result === false {
            throw new Exception("Failed to write to file: " . filePath, Exception::WRITE_ERROR);
        }
        
        return true;
    }
    
    /**
     * Read value from a device file
     *
     * @param string filename File name (e.g., "enable", "period")
     * @return string File contents
     * @throws Pwm\Exception on error
     */
    protected function readFile(string filename) -> string
    {
        var filePath, content;
        
        let filePath = this->devicePath . "/" . filename;
        
        if !file_exists(filePath) {
            throw new Exception("File does not exist: " . filePath, Exception::DEVICE_NOT_FOUND);
        }
        
        let content = file_get_contents(filePath);
        
        if content === false {
            throw new Exception("Failed to read from file: " . filePath, Exception::READ_ERROR);
        }
        
        return trim(content);
    }
}

