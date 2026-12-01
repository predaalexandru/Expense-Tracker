<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\DefaultCategoryProvisioner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('categories:ensure-defaults')]
#[Description('Creates missing default categories for every existing user.')]
class EnsureDefaultCategories extends Command
{
    public function __construct(private readonly DefaultCategoryProvisioner $provisioner)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        User::query()->chunkById(200, function ($users): void {
            foreach ($users as $user) {
                $this->provisioner->provisionFor($user);
            }
        });

        $this->components->info('Default categories are present for all users.');

        return self::SUCCESS;
    }
}
