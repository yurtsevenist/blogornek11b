<?php

namespace Database\Seeders;

use App\Models\Blog;
use App\Models\BlogComment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoBlogCommentsSeeder extends Seeder
{
    private const COMMENTS_PER_BLOG = 1000;
    private const ROOT_COUNT = 300;
    private const REPLY_COUNT = 560;

    private const ROOT_TEXTS = [
        'Konuyu sade ve anlaşılır biçimde açıklamışsınız.',
        'Özellikle verdiğiniz örnekler konuyu daha anlaşılır kılmış.',
        'Bu başlık üzerine düşünmek için güzel bir başlangıç olmuş.',
        'Anlatım akıcı, yazı boyunca ilgimi korudu.',
        'Konuya farklı bir açıdan bakmamı sağladı, teşekkürler.',
        'Özet bölümünü çok faydalı buldum.',
        'Benzer deneyimler yaşayanlar için yol gösterici olabilir.',
        'Araştırıp not aldım, paylaşım için teşekkür ederim.',
        'Günlük hayatta karşılığını gördüğümüz bir konuya değinmişsiniz.',
        'Yazının devamını ve yeni yazıları merakla bekliyorum.',
        'Dengeli ve anlaşılır bir değerlendirme olmuş.',
        'Kısa ama üzerinde düşünmeye değer bir yazı.',
    ];

    private const REPLY_TEXTS = [
        'Ben de aynı noktayı önemli buldum.',
        'Katılıyorum, verdiğiniz örnek konuyu iyi açıklıyor.',
        'Bu açıdan düşünmemiştim, katkınız için teşekkürler.',
        'Benim deneyimim de buna benzer olmuştu.',
        'Güzel bir ekleme, tartışmayı tamamlıyor.',
        'Bu konuda yeni kaynaklar bulursam paylaşacağım.',
        'Aynı fikirdeyim; özellikle sonuç kısmı dikkat çekici.',
        'Yorumunuz için teşekkürler, faydalı oldu.',
        'Bence de konuya bu tarafından bakmak gerekiyor.',
        'Paylaştığınız ayrıntı yazıyı daha da anlaşılır kılıyor.',
    ];

    public function run(): void
    {
        $blogs = Blog::visibleToPublic()->orderBy('id')->take(3)->get();
        if ($blogs->isEmpty()) {
            $this->command?->warn('Yayımlanmış blog yazısı bulunamadı; demo yorum eklenmedi.');
            return;
        }

        $users = collect(range(1, 12))->map(function (int $number) {
            $email = sprintf('demo.commenter%02d@example.test', $number);

            return User::firstOrCreate(['email' => $email], [
                'name' => sprintf('Örnek Okur %02d', $number),
                'password' => Hash::make(Str::random(64)),
                'role' => 'kullanıcı',
            ]);
        })->values();

        foreach ($blogs as $blog) {
            $this->seedBlog($blog, $users);
            $this->command?->info("{$blog->title}: ".self::COMMENTS_PER_BLOG.' demo yorum hazır.');
        }
    }

    private function seedBlog(Blog $blog, $users): void
    {
        $rootIds = [];
        $replyIds = [];
        $texts = array_merge(self::ROOT_TEXTS, self::REPLY_TEXTS);

        for ($number = 1; $number <= self::COMMENTS_PER_BLOG; $number++) {
            if ($number <= self::ROOT_COUNT) {
                $parentId = null;
                $createdAt = now()->subDays(90)->addHours($number % 400);
            } elseif ($number <= self::ROOT_COUNT + self::REPLY_COUNT) {
                $parentId = $rootIds[($number - self::ROOT_COUNT - 1) % count($rootIds)];
                $createdAt = now()->subDays(50)->addMinutes($number);
            } else {
                $parentId = $replyIds[($number - self::ROOT_COUNT - self::REPLY_COUNT - 1) % count($replyIds)];
                $createdAt = now()->subDays(20)->addMinutes($number);
            }

            $key = sprintf('demo-v1-blog-%d-comment-%04d', $blog->id, $number);
            $comment = BlogComment::firstOrCreate(
                ['seed_key' => $key],
                [
                    'blog_id' => $blog->id,
                    'user_id' => $users[($number - 1) % $users->count()]->id,
                    'parent_id' => $parentId,
                    'body' => sprintf('[ÖRNEK #%04d] %s', $number, $texts[($number - 1) % count($texts)]),
                    'status' => 'visible',
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );

            if ($number <= self::ROOT_COUNT) {
                $rootIds[] = $comment->id;
            } elseif ($number <= self::ROOT_COUNT + self::REPLY_COUNT) {
                $replyIds[] = $comment->id;
            }
        }
    }
}
