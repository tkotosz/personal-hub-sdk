<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Tests;

use PHPUnit\Framework\TestCase;

/** The README's example runs, and prints what its comments on their own lines say. */
final class ReadmeTest extends TestCase
{
    public function testTheExampleRunsAsShown(): void
    {
        $readme = (string) file_get_contents(__DIR__ . '/../README.md');
        if (preg_match('/```php\n(<\?php\n.*?)```/s', $readme, $match) !== 1) {
            self::fail('no example');
        }
        $code = $match[1];
        if (preg_match_all('~^\s*// (.+)$~m', $code, $expected) < 1) {
            self::fail('no output shown in a comment');
        }

        $file = tempnam(sys_get_temp_dir(), 'readme');
        if ($file === false) {
            self::fail('no temporary file');
        }
        $autoload = var_export(realpath(__DIR__ . '/../vendor/autoload.php'), true);
        file_put_contents($file, preg_replace('/^<\?php\n/', "<?php\nrequire $autoload;\n", $code));
        try {
            exec(sprintf('%s %s 2>&1', escapeshellarg(PHP_BINARY), escapeshellarg($file)), $output, $status);
        } finally {
            unlink($file);
        }

        self::assertSame(0, $status, implode("\n", $output));
        self::assertSame($expected[1], $output);
    }
}
