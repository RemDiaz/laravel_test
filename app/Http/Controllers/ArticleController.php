<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ArticleMail;
use App\Jobs\VeryLongJob;
use App\Events\NewArticleEvent;
use App\Models\User;
use App\Notifications\NewArticleNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Cache;

class ArticleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $page = request()->get('page', 1);
        $articles = Cache::remember('articles_page_' . $page, 60,
            function(){
                return Article::latest()->paginate(5);
            });
        return view('articles/show', ['articles' => $articles]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->authorize('create', [self::class]);
        return view('articles/create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'datePublic'=>'required',
            'title'=>'required',
            'desc'=>'required'
        ]);

        $article=new Article;
        $article->datePublic = $request->datePublic;
        $article->title = $request->title;
        $article->shortDesc = $request->shortDesc;
        $article->desc = $request->desc;
        $result = $article->save();
        if ($result) {
            event(new NewArticleEvent($article));
            Cache::forever('article_' . $article->id, Article::with(['comments' => function ($query) {
                $query->where('is_approved', true)->with('user');
            }])->findOrFail($article->id));
            $pages = ceil(Article::count() / 5);
            for ($page = 1; $page <= $pages; $page++) {
                Cache::forget('articles_page_' . $page);
            }
            VeryLongJob::dispatch($article);
            $readers = User::where('id', '!=', auth()->id())->get();
            Notification::send($readers, new NewArticleNotification($article));
        }
        return redirect()->route('article.index');

    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Article  $article
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {   
        $article = Cache::rememberForever('article_' . $id, function() use($id){
            return Article::with(['comments' => function ($query) {
                $query->where('is_approved', true)->with('user');
            }])->findOrFail($id);
        });
        return view('articles.index', compact('article'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Article  $article
     * @return \Illuminate\Http\Response
     */
    public function edit(Article $article)
    {
        return view('articles/edit', ['article'=> $article]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Article  $article
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Article $article)
    {
        $request->validate([
            'datePublic'=>'required',
            'title'=>'required',
            'desc'=>'required'
        ]);

        $article->datePublic = $request->datePublic;
        $article->title = $request->title;
        $article->shortDesc = $request->shortDesc;
        $article->desc = $request->desc;
        $result =$article->save();
        if ($result) {
            Cache::forget('article_' . $article->id);
            $pages = ceil(Article::count() / 5);
            for ($page = 1; $page <= $pages; $page++) {
                Cache::forget('articles_page_' . $page);
            }
        }
        return redirect()->route('article.show', ['article'=>$article->id]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Article  $article
     * @return \Illuminate\Http\Response
     */
    public function destroy(Article $article)
    {
        $id = $article->id;
        $article->delete();
        Cache::forget('article_' . $id);
        $pages = ceil(Article::count() / 5);
        for ($page = 1; $page <= $pages + 1; $page++) {
            Cache::forget('articles_page_' . $page);
        }
        return redirect()->route('article.index');
    }
}
