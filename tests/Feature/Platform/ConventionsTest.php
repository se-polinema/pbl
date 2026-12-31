<?php

use Illuminate\Support\Facades\File;

function sourceLinesMatching(array $directories, string $pattern): array
{
    $matches = [];

    foreach ($directories as $directory) {
        foreach (File::allFiles(base_path($directory)) as $file) {
            foreach (explode("\n", $file->getContents()) as $number => $line) {
                if (preg_match($pattern, $line)) {
                    $matches[] = $directory.'/'.$file->getRelativePathname().':'.($number + 1);
                }
            }
        }
    }

    return $matches;
}

it('uses whole words for variable names', function () {
    expect(sourceLinesMatching(['app', 'database'], '/\$(tm|att|bl|lb|bc|ev)\b/'))->toBe([]);
});

it('keeps the Indonesian study program abbreviation at the SIAKAD boundary only', function () {
    expect(sourceLinesMatching(['app', 'tests/Feature', 'resources/js'], '/([\'"]prodi[\'"]|\$prodi\b)(?!.*sourceLinesMatching)/'))->toBe([]);
});

it('writes status, type, role and mode values as enum cases', function () {
    $attribute = '(status|type|role|verdict|visibility|column|priority|sharing_mode|join_mode|verification_status|auth_provider|scope|semester_type)';

    $patterns = [
        "compared with a literal" => "/->{$attribute}\s*(===|!==|==|!=)\s*'/",
        "searched in literals"    => "/in_array\(\\\$\w+->{$attribute},\s*\[\s*'/",
        "assigned a literal"      => "/(?<!with\()['\"]{$attribute}['\"]\s*=>\s*'(?!required|sometimes|nullable)/",
        "filtered by a literal"   => "/where(In|NotIn|Not)?\(\s*['\"](\w+\.)?{$attribute}['\"],\s*('[!=<>]+',\s*)?(\[\s*)?'(?![!=<>])/",
    ];

    foreach ($patterns as $description => $pattern) {
        expect(sourceLinesMatching(['app'], $pattern))->toBe([], "A status value is {$description}");
    }
});
