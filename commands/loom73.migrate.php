<?php

namespace Loom73\Shuttle;

use Loom73\Woodframe\Config;
use Loom73\Woodframe\Errata;
use Loom73\Shuttle\CLI;
use PDO;
use PDOException;

final class Loom73Migrate
{
    protected PDO $pdo;
    private string $migrations_path = ROOT_DIR . DIRECTORY_SEPARATOR . 'php-exe' . DIRECTORY_SEPARATOR . 'migrate';
    private array $migrations_to_run = [];
    public function __construct()
    {
        $cli = new CLI();

        // Read Contents of Migration Directory
        $migrations = scandir($this->migrations_path);
        echo "Reading contents of " . $this->migrations_path . "... \n" . PHP_EOL;
        foreach ($migrations as $migration) :
            if (is_file($this->migrations_path. DIRECTORY_SEPARATOR . $migration) && str_ends_with($migration, '.sql')) :
                echo "found migration: " . $cli->cout_color( $this->migrations_path . DIRECTORY_SEPARATOR . $migration, 'yellow') . PHP_EOL;
                $this->migrations_to_run[$migration] = $this->migrations_path . DIRECTORY_SEPARATOR . $migration;
            endif;
        endforeach;

        /** check if we have to run migrations */
        if(!empty($this->migrations_to_run)):
            /** Set up PDO */
            $DNS = $_SERVER['DBTYPE'] .
                ':dbname=' . $_SERVER['DBNAME'] .
                ';host=' . $_SERVER['DBHOST'] .
                ';port=' . $_SERVER['DBPORT'] .
                ';charset=utf8mb4';

            $this->pdo = new PDO(
                $DNS,
                $_SERVER['DBUSER'],
                $_SERVER['DBPASS']
            );
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            /** Run the migrations */
            foreach($this->migrations_to_run as $label => $runnable_migration) :
                $migration_contents = file_get_contents($runnable_migration);
                echo "Running " . $label . PHP_EOL;

                try {
                    $q = $this->pdo->prepare($migration_contents)->execute();

                    if($q):
                        echo $cli->cout_color("Successful!", 'green').PHP_EOL;
                        // if successful, append  timestamp to filename
                        $renamer = rename($runnable_migration, $runnable_migration.'.'.time());
                        if($renamer):
                            echo "migration file renamed." . PHP_EOL;
                        endif;
                    endif;
                }
                catch (PDOException $e) {
                    echo $cli->cout_color("ERROR", 'red') . PHP_EOL .'[' . $e->getFile() . ': ' . $e->getLine() . '] '. $e->getMessage() . PHP_EOL;
                    exit(1);
                }
            endforeach;
        else:
            echo "No migrations to run." . PHP_EOL;
        endif;
    }
}