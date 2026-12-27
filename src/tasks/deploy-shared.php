<?php

namespace SR\Deployer;

use Deployer\Exception\Exception;
use function Deployer\desc;
use function Deployer\get;
use function Deployer\parse;
use function Deployer\run;
use function Deployer\task;

/**
 * Does the same as Deployer's own deploy:shared, but sends all commands as one script.
 * The stock task opens an SSH session per command: 4 per shared dir and 6 per shared file.
 */
desc('Creates symlinks for shared files and dirs');
task('deploy:shared', function () {
    $dirs = array_map(static fn(string $dir): string => trim(parse($dir), '/'), get('shared_dirs'));
    $files = array_map(static fn(string $file): string => parse($file), get('shared_files'));

    foreach ($dirs as $a) {
        foreach ($dirs as $b) {
            if ($a !== $b && str_starts_with("$a/", "$b/")) {
                throw new Exception("Can not share same dirs `$a` and `$b`.");
            }
        }
    }

    $script = ['set -e', 'shared={{deploy_path}}/shared', 'release={{release_path}}'];

    foreach ($dirs as $dir) {
        $parent = dirname($dir);
        // Create the shared dir on first use, with the content that the release ships.
        $script[] = "if [ ! -d \$shared/$dir ]; then";
        $script[] = "    mkdir -p \$shared/$dir";
        $script[] = "    if [ -d \$release/$dir ]; then cp -r \$release/$dir \$shared/$parent; fi";
        $script[] = 'fi';
        $script[] = "rm -rf \$release/$dir";
        $script[] = "mkdir -p \$release/$parent";
        $script[] = "{{bin/symlink}} \$shared/$dir \$release/$dir";
    }

    foreach ($files as $file) {
        $parent = dirname($file);
        $script[] = "mkdir -p \$shared/$parent \$release/$parent";
        $script[] = "if [ ! -f \$shared/$file ] && [ -f \$release/$file ]; then cp -r \$release/$file \$shared/$file; fi";
        $script[] = "if [ -f \$release/$file ]; then rm -rf \$release/$file; fi";
        $script[] = "[ -f \$shared/$file ] || touch \$shared/$file";
        $script[] = "{{bin/symlink}} \$shared/$file \$release/$file";
    }

    run(implode("\n", $script));
});
