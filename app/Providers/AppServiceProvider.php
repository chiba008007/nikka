<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use JeroenNoten\LaravelAdminLte\Events\BuildingMenu;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();
        //
        Event::listen(BuildingMenu::class, function (BuildingMenu $event) {
            $event->menu->add([
                'text'  => __('sanka.title.dashboard'),
                'route' => 'home.list',
                'icon'  => 'fas fa-fw fa-share',
            ]);
            // dashboard
            if (request()->routeIs('home.*')) {

                $event->menu->add([
                    'text' => '設定',
                    'route' => 'home.list.setting',
                    'icon' => 'fas fa-fw fa-cog',
                ]);

                $event->menu->add([
                    'text'  => __('sanka.title.list'),
                    'route' => 'sanka.list.index',
                    'icon'  => 'fas fa-fw fa-user',
                ]);
                $event->menu->add([
                    'text'  => '講演一覧',
                    'route' => 'koen.list.index',
                    'icon'  => 'fas fa-fw fa-microphone',
                ]);
                $event->menu->add([
                    'text'  => __('sanka.title.mailedit'),
                    'route' => 'home.list.mail',
                    'icon'  => 'fas fa-fw fa-envelope',
                ]);


            }
            // 参加管理画面

            if (request()->routeIs('sanka.*')) {

                $event->menu->add([
                    'header' => '参加管理',
                ]);
                $event->menu->add([
                    'text'  => __('sanka.title.list'),
                    'route' => 'sanka.list.index',
                    'icon'  => 'fas fa-fw fa-user',
                ]);

                $event->menu->add([
                    'text'  => __('sanka.title.create'),
                    'route'   => 'sanka.list.create',
                    'icon'  => 'fas fa-fw fa-edit',
                ]);
                $event->menu->add([
                    'text'  => __('sanka.title.csv'),
                    'route'   => 'sanka.list.csv',
                    'icon'  => 'fas fa-fw fa-download',
                ]);
                $event->menu->add([
                    'text'  => __('sanka.title.history'),
                    'route'   => 'sanka.list.history',
                    'icon'  => 'fas fa-fw fa-history',
                ]);
                $event->menu->add([
                    'text'  => __('sanka.title.mailedit'),
                    'url'  => route('home.list.mail', ['type' => 'PARTICIPATION_APPLICATION']),
                    'icon'  => 'fas fa-fw fa-envelope',
                ]);

                $event->menu->add([
                    'text'  => __('sanka.title.editform'),
                    'icon'  => 'fas fa-fw fa-barcode',
                    // 配下にサブメニューを定義
                    'submenu' => [
                        [
                            'text'  => '入力ページ',
                            'route' => 'sanka.list.editform',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '確認ページ',
                            'route' => 'sanka.list.confirm',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '完了ページ',
                            'route' => 'sanka.list.complete',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '参加申込ﾛｸﾞｲﾝﾍﾟｰｼﾞ',
                            'route' => 'sanka.list.loginform',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '参加登録費',
                            'route' => 'sanka.list.fee',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                    ],
                ]);
            } elseif // 講演管理画面
            (request()->routeIs('koen.*')) {

                $event->menu->add([
                    'header' => '講演管理',
                ]);

                $event->menu->add([
                    'text'  => '講演一覧',
                    'route' => 'koen.list.index',
                    'icon'  => 'fas fa-fw fa-microphone',
                ]);
                $event->menu->add([
                    'text'  => '講演登録',
                    'route' => 'koen.list.regist',
                    'icon'  => 'fas fa-fw fa-id-card',
                ]);
                $event->menu->add([
                    'text'  => __('sanka.title.history'),
                    'route'   => 'koen.list.history',
                    'icon'  => 'fas fa-fw fa-history',
                ]);
                $event->menu->add([
                    'text'  => 'CSVダウンロード',
                    'route' => 'koen.list.csv',
                    'icon'  => 'fas fa-fw fa-download',
                ]);
                $event->menu->add([
                    'text'  => '発表番号アップロード',
                    'route' => 'koen.list.upload',
                    'icon'  => 'fas fa-fw fa-upload',
                ]);
                $event->menu->add([
                    'text'  => '予稿原稿PDF一括ダウンロード',
                    'route' => 'koen.list.download.manuscript',
                    'icon'  => 'fas fa-fw fa-download',
                ]);
                $event->menu->add([
                    'text'  => 'フラッシュ発表PPT一括ダウンロード',
                    'route' => 'koen.list.download.flash',
                    'icon'  => 'fas fa-fw fa-download',
                ]);

                $event->menu->add([
                    'text'  => 'ポスターPDF一括ダウンロード',
                    'route' => 'koen.list.download.poster',
                    'icon'  => 'fas fa-fw fa-download',
                ]);

                $event->menu->add([
                    'text'  => 'Word出力',
                    'route' => 'koen.list.word',
                    'icon'  => 'fas fa-fw fa-file-word',
                ]);

                $event->menu->add([
                    'text'  => __('sanka.title.mailedit'),
                    'url'   =>  route('home.list.mail', ['type' => 'PRESENTATION_APPLICATION']),
                    'icon'  => 'fas fa-fw fa-envelope',
                ]);
                $event->menu->add([
                    'text'  => __('koen.title.editform'),
                    'route' => 'home.list',
                    'icon'  => 'fas fa-fw fa-barcode',
                    'submenu' => [
                        [
                            'text'  => 'ログインページ',
                            'route' => 'koen.list.loginform',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '講演申込ページ',
                            'route' => 'koen.list.koenform',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '著者/所属/原稿',
                            'route' => 'koen.list.author',
                            'icon'  => 'far fa-fw fa-square',
                        ],
                        [
                            'text'  => '確認画面説明文',
                            'route' => 'koen.list.confirm',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '完了画面説明文',
                            'route' => 'koen.list.finish',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '講演申込編集ログイン',
                            'route' => 'koen.edit.login',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '要旨原稿ログイン',
                            'route' => 'koen.manual.login',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '要旨原稿登録フォーム',
                            'route' => 'koen.manual.form',
                            'icon'  => 'far fa-fw fa-square',
                        ],
                    ]
                ]);
            } elseif (request()->routeIs('edit.top', 'edit.top.*')) {

                $event->menu->add([
                    'text'  => __('事前参加登録のご案内編集'),
                    'url'   =>  route('edit.top'),
                    'icon'  => 'fas fa-fw fa-file',
                ]);
                $event->menu->add([
                    'text'  => __('発表申込のご案内編集'),
                    'url'   =>  route('edit.top.koen'),
                    'icon'  => 'fas fa-fw fa-volume-up',
                ]);
                $event->menu->add([
                    'text'  => __('バナー広告登録'),
                    'route' => 'edit.top.banner.index',
                    'icon'  => 'fas fa-fw fa-list-ol',
                    'submenu' => [
                        [
                            'text'  => '一覧',
                            'route' => 'edit.top.banner.index',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                        [
                            'text'  => '新規登録',
                            'route' => 'edit.top.banner.create',
                            'icon'  => 'far fa-fw fa-circle',
                        ],
                    ]
                ]);
            }
        });
    }
}
