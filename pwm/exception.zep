/**
 * PWM Exception
 *
 * Custom exception class for PWM operations
 *
 * @package PWM
 * @author Angel Gonzalez
 */

namespace Pwm;

class Exception extends \Exception
{
    /**
     * Device not found error
     */
    const DEVICE_NOT_FOUND = 1001;
    
    /**
     * Permission denied error
     */
    const PERMISSION_DENIED = 1002;
    
    /**
     * Invalid parameter error
     */
    const INVALID_PARAMETER = 1003;
    
    /**
     * Read error
     */
    const READ_ERROR = 1004;
    
    /**
     * Write error
     */
    const WRITE_ERROR = 1005;
    
    /**
     * Device path not set error
     */
    const DEVICE_PATH_NOT_SET = 1006;
}


