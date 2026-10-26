<?php
/**
 * SMCstylus_MainCore – runs one child process from an argument list, with a time limit.
 *
 * No shell is involved (proc_open with an array), the environment is reduced to a fixed PATH, the child runs
 * at the lowest priority (nice -n 19) when /usr/bin/nice exists, and each output stream is capped at 1 MB.
 * Meant for cron and CLI work (for example cwebp), never for a storefront request.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Process;

class Runner
{
    private const NICE = '/usr/bin/nice';
    private const ENV = ['PATH' => '/usr/bin:/bin'];
    /** Bytes kept per stream; the rest is read and discarded so the child never blocks on a full pipe. */
    private const MAX_OUTPUT = 1048576;

    /**
     * True when proc_open can be called here (it exists and is not listed in disable_functions).
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        if (!function_exists('proc_open')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        return !in_array('proc_open', $disabled, true);
    }

    /**
     * Runs the command and waits at most $timeoutSeconds; on the deadline the child is killed (SIGKILL).
     *
     * @param string[] $argv Program and arguments, passed as is (no shell, no quoting).
     * @param int $timeoutSeconds
     * @param string|null $cwd
     * @return array{exit:int, stdout:string, stderr:string, timedOut:bool} exit is -1 on timeout or when the
     *         process could not be started
     */
    public function run(array $argv, int $timeoutSeconds, ?string $cwd = null): array
    {
        $result = ['exit' => -1, 'stdout' => '', 'stderr' => '', 'timedOut' => false];
        if (!$this->isAvailable() || $argv === []) {
            return $result;
        }
        if (is_executable(self::NICE)) {
            $argv = array_merge([self::NICE, '-n', '19'], array_values($argv));
        }
        $process = @proc_open(
            $argv,
            [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $cwd,
            self::ENV
        );
        if (!is_resource($process)) {
            return $result;
        }
        $open = [1 => $pipes[1], 2 => $pipes[2]];
        $names = [1 => 'stdout', 2 => 'stderr'];
        foreach ($open as $pipe) {
            stream_set_blocking($pipe, false);
        }
        $deadline = microtime(true) + $timeoutSeconds;
        $exit = -1;

        while (true) {
            // a short select keeps the deadline honoured even when the child writes nothing
            if ($open) {
                $read = $open;
                $write = $except = null;
                if (@stream_select($read, $write, $except, 0, 100000) > 0) {
                    foreach ($read as $key => $pipe) {
                        $this->drain($pipe, $result[$names[$key]], $open, $key);
                    }
                }
            } else {
                usleep(20000);
            }
            $status = proc_get_status($process);
            if (!$status['running']) {
                $exit = $status['exitcode'];
                foreach ($open as $key => $pipe) { // whatever the child wrote last
                    $this->drain($pipe, $result[$names[$key]], $open, $key);
                }
                break;
            }
            if (microtime(true) >= $deadline) {
                proc_terminate($process, 9);
                $result['timedOut'] = true;
                break;
            }
        }

        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_close($process);
        $result['exit'] = $result['timedOut'] ? -1 : $exit;
        return $result;
    }

    /**
     * Reads everything currently available from a pipe, keeping at most MAX_OUTPUT bytes; drops it from $open at EOF.
     *
     * @param resource $pipe
     * @param string $buffer
     * @param array $open
     * @param int $key
     * @return void
     */
    private function drain($pipe, string &$buffer, array &$open, int $key): void
    {
        while (($chunk = fread($pipe, 65536)) !== false && $chunk !== '') {
            $room = self::MAX_OUTPUT - strlen($buffer);
            if ($room > 0) {
                $buffer .= substr($chunk, 0, $room);
            }
        }
        if (feof($pipe)) {
            unset($open[$key]);
        }
    }
}
