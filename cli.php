#!/usr/bin/env php
<?php

// Example usage: ./cli.php --create-project --name "My App" --short-name myapp --overwrite --dest /var/www/myapp/ --root-domain myapp.com

require __DIR__ . '/includes/common.php';

class Cli
{
    public function createProject(array $options): void
    {
        $app_name = $options['name'] ?? $options['n'] ?? '';

        $short_name = strtolower($options['short-name'] ?? $options['s'] ?? '');

        // Root domain for the project
        $root_domain = $options['root-domain'] ?? $options['r'] ?? null;

        // Destination of project to create
        $destination = $options['dest'] ?? $options['d'] ?? "";
        $destination = realpath($destination);

        // Overwrite project
        $overwrite = (isset($options['overwrite']) || isset($options['o'])) ? true : false;

        if (empty($app_name)) {
            throw new Exception("Project app name not provided");
        } elseif (empty($short_name)) {
            throw new Exception("Project short name not provided");
        } elseif (empty($destination)) {
            throw new Exception("Project destination not provided");
        } elseif (!is_dir($destination)) {
            throw new Exception("Destination '$destination' does not exist or is not a directory");
        } elseif (empty($root_domain)) {
            throw new Exception("Root domain not provided");
        } elseif (!str_contains($destination, "/var/www/")) {
            throw new Exception("Destination must be under '/var/www/'");
        }

        $unzip_options = "";

        if ($overwrite) {
            $unzip_options .= "-o ";
            shell_exec("rm -rf $destination/*");
        }

        shell_exec("unzip {$unzip_options}/var/www/wolfgang/resources/template.zip -d $destination");

        $result = rename("$destination/src/main/php/com/__short_name__", "$destination/src/main/php/com/$short_name");

        if (!$result) {
            die("Failed to rename '$destination/src/main/php/com/__short_name__' to '$destination/src/main/php/com/$short_name'" . PHP_EOL);
        }

        $wolfgang_version = WOLFGANG_VERSION;

        // Short name
        $result = shell_exec("sed -i -e 's/__short_name__/{$short_name}/g' $destination/composer.json");
        $result = shell_exec("sed -i -e 's/__short_name__/{$short_name}/g' $destination/includes/constants.php");
        $result = shell_exec("sed -i -e 's/__short_name__/{$short_name}/g' $destination/config/default/app.ini");
        $result = shell_exec("sed -i -e 's/__short_name__/{$short_name}/g' $destination/config/default/database.ini");

        // App name
        $result = shell_exec("sed -i -e 's/__app_name__/{$app_name}/g' $destination/config/default/app.ini");

        // Root domain
        $result = shell_exec("sed -i -e 's/__root_domain__/{$root_domain}/g' $destination/config/default/app.ini");

        // Wolfgang version
        $result = shell_exec("sed -i -e 's/__WOLFGANG_VERSION__/{$wolfgang_version}/g' $destination/composer.json");

        // Copy Wolfgang
        $result = shell_exec("rsync -av --exclude '.cache' --exclude '*.git' --exclude '*.gitmodules' --exclude '*.project' --exclude '*.buildpath' --exclude '*.phplint.cache' --exclude 'composer.lock' /var/www/wolfgang/ $destination/src/main/php/com/$short_name/Wolfgang/");

        $result = shell_exec("cd $destination/ && composer install");

        echo "Done creating project" . PHP_EOL;
    }
}

$commands = [
    "help" => [],
    "version" => [],
    "create-project" => [
        [
            "a:",
            "n:",
            "r:",
            "d:",
            "o"
        ],
        [
            "name:",
            "short-name:",
            "root-domain:",
            "dest:",
            "overwrite"
        ]
    ]
];

$shortopts = [];
$longopts = [];

foreach ($commands as $command => $options) {
    $longopts[] = "$command";

    if (empty($options)) {
        continue;
    }

    $longopts = array_merge($longopts, $options[1]);
    $shortopts = array_merge($shortopts, $options[0]);
}

$shortopts = implode("", $shortopts);
$cli_options = getopt($shortopts, $longopts);
$cli = new Cli();

try {
    if (empty($cli_options)) {
        $cli_options['help'] = ""; // Force help command
    }

    foreach ($commands as $command_name => $options) {
        if (array_key_exists($command_name, $cli_options)) {
            switch ($command_name) {
                case 'version':
                    echo WOLFGANG_VERSION_NAME . PHP_EOL;
                    break;

                case 'create-project':
                    $cli->createProject($cli_options);
                    break;

                default:
                    echo WOLFGANG_VERSION_NAME . PHP_EOL . PHP_EOL;
                    echo file_get_contents("resources/HELP.txt") . PHP_EOL;
                    break;
            }
        }
    }
} catch (Exception $e) {
    die($e->getMessage() . PHP_EOL);
}
