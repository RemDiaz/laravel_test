<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ArticleView;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class SendDailyStatistics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'statistics:send';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'to moderators';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $viewsCount = ArticleView::whereDate('created_at', today())->count();
        $commentsCount = Comment::whereDate('created_at', today())->count();
        $moderators = User::where('role_id', 1)->get();

        foreach ($moderators as $moderator) {
            Mail::raw(
                "Статистика сайта за " . today()->format('d.m.Y') . "\n\n" .
                "Количество просмотров статей: {$viewsCount}\n" .
                "Количество новых комментариев: {$commentsCount}",
                function ($message) use ($moderator) {
                    $message->to($moderator->email)->subject('Ежедневная статистика сайта');
                }
            );
        }
        $this->info('Статистика успешно отправлена модераторам.');
        return Command::SUCCESS;
    }
}
