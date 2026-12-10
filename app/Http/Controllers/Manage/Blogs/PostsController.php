<?php

namespace App\Http\Controllers\Manage\Blogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manage\Blogs\StoreBlogPostRequest;
use App\Http\Requests\Manage\Blogs\UpdateBlogPostRequest;
use App\Models\Manage\Blogs\BlogCategory;
use App\Models\Manage\Blogs\BlogTag;
use App\Models\Manage\Blogs\Post;
use App\Services\AiSeo\BlogResponseText;
use App\Services\AiSeo\ContentHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostsController extends Controller
{
    // ---------------
    // List all posts
    // ---------------
    public function index(Request $request)
    {
        $query = Post::with('author')
            ->orderByDesc('created_at');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            $query->where('is_published', $request->status === 'published' ? 1 : 0);
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $posts      = $query->paginate(20)->withQueryString();
        $categories = BlogCategory::orderBy('name')->get();


        return view('manage.blogs.posts.index', compact('posts', 'categories'));
    }

    // ---------------
    // Show create form
    // ---------------
    public function create()
    {
        $categories = BlogCategory::orderBy('name')->get();
        $tags       = BlogTag::orderBy('name')->get();


        return view('manage.blogs.posts.create', compact('categories', 'tags'));
    }

    // ---------------
    // Store new post
    // ---------------
    public function store(StoreBlogPostRequest $request)
    {
        $data = $request->validated();
        $data['author_id'] = Auth::id();
        $data['slug'] = Str::slug($data['title']) . '-' . Str::random(5);
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? now() : null;
        $post = $this->savePost($request, $data);

        return redirect()->route('manage.blogs.posts.show', $post->id)
            ->with('success', 'Blog post created successfully.');
    }

    public function show(string $id, ContentHtml $html)
    {
        $post = Post::with(['author', 'category', 'tags'])->findOrFail($id);
        $previewContent = $html->clean(BlogResponseText::legacyArticle($post->content, $post->title), absoluteLinks: true);

        return view('manage.blogs.posts.show', compact('post', 'previewContent'));
    }

    // ---------------
    // Show edit form
    // ---------------
    public function edit(string $id)
    {
        $post       = Post::with('tags')->findOrFail($id);
        $categories = BlogCategory::orderBy('name')->get();
        $tags       = BlogTag::orderBy('name')->get();
        $postTagIds = $post->tags->pluck('id')->toArray();


        return view('manage.blogs.posts.edit', compact('post', 'categories', 'tags', 'postTagIds'));
    }

    // ---------------
    // Update post
    // ---------------
    public function update(UpdateBlogPostRequest $request, string $id)
    {
        $data = $request->validated();
        $data['is_published'] = $request->boolean('is_published');
        $post = $this->savePost($request, $data, $id);

        return redirect()->route('manage.blogs.posts.show', $post->id)
            ->with('success', 'Blog post updated successfully.');
    }

    private function savePost(Request $request, array $data, ?string $id = null): Post
    {
        unset($data['seo_meta_title'], $data['seo_meta_description'], $data['seo_baseline']);
        unset($data['tags']);
        $newFiles = [];
        $committed = false;
        try {
            return DB::transaction(function () use ($request, $data, $id, &$newFiles, &$committed): Post {
                DB::afterCommit(function () use (&$committed): void {
                    $committed = true;
                });
                $post = $id === null ? new Post : Post::query()->lockForUpdate()->findOrFail($id);
                if ($id !== null && $data['is_published'] && !$post->is_published) {
                    $data['published_at'] = now();
                }
                foreach (['thumbnail', 'banner'] as $field) {
                    if (!$request->hasFile($field)) {
                        continue;
                    }
                    $old = $post->{$field};
                    $data[$field] = $newFiles[] = $this->saveBlogFile($request->file($field), $field);
                    if ($old && $old !== $data[$field]) {
                        DB::afterCommit(fn () => @unlink(public_path($old)));
                    }
                }
                $post->fill($data)->save();
                $post->tags()->sync($request->input('tags') ?? []);


                return $post;
            });
        } catch (\Throwable $error) {
            // Retain the original media when a save rolls back.
            if (!$committed) {
                foreach ($newFiles as $path) {
                    @unlink(public_path($path));
                }
            }
            throw $error;
        }
    }

    // ---------------
    // Delete post
    // ---------------
    public function destroy(string $id)
    {
        $post = Post::findOrFail($id);

        if ($post->thumbnail) {
            @unlink(public_path($post->thumbnail));
        }
        if ($post->banner) {
            @unlink(public_path($post->banner));
        }

        $post->tags()->detach();
        $post->delete();

        return redirect()->route('manage.blogs.posts.index')
            ->with('success', 'Blog post deleted.');
    }

    // ---------------
    // Toggle publish status
    // ---------------
    public function togglePublish(string $id)
    {
        $post               = Post::findOrFail($id);
        $post->is_published = ! $post->is_published;
        $post->published_at = $post->is_published ? now() : null;
        $post->save();

        $label = $post->is_published ? 'published' : 'unpublished';

        return redirect()->route('manage.blogs.posts.index')
            ->with('success', "Post {$label} successfully.");
    }

    // ---------------
    // Inline Editor Media Upload - used by Quill's image/video toolbar buttons
    // ---------------
    public function uploadMedia(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,gif,mp4,webm,ogg|max:20480',
        ]);

        $file = $request->file('file');
        $path = $this->saveBlogFile($file, 'content');

        return response()->json(['url' => asset($path)]);
    }

    // ---------------
    // Save an uploaded blog file (thumbnail, banner, or inline content) to public/uploads/blog
    // ---------------
    private function saveBlogFile(\Illuminate\Http\UploadedFile $file, string $prefix = 'file'): string
    {
        $destination = public_path('uploads/blog');
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $name     = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));
        $filename = sprintf('%s-%s.%s', Str::uuid(), $name ?: $prefix, $file->extension());

        if (! @copy($file->getRealPath(), $destination . DIRECTORY_SEPARATOR . $filename)) {
            throw new \RuntimeException('Unable to save blog file: ' . $filename);
        }

        return 'uploads/blog/' . $filename;
    }
}
