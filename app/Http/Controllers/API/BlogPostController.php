<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;


class BlogPostController extends Controller
{
    /**
     * Display published posts with pagination
     */
    public function index()
    {
        $posts = BlogPost::with(['author:id,name', 'category:id,name'])
            ->published()
            ->latest('published_at')
            ->paginate(10);

        return response()->json([
            'status' => 'success',
            'count'  => $posts->total(),
            'data'   => $posts,
        ]);
    }

    /**
     * Store a newly created blog post
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'content'     => 'required|string',
            'category_id' => 'required|numeric|exists:blog_categories,id',
            'thumbnail'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:3048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'fail',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Thumbnail
        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('posts', 'public');
        }

        $isAdmin = ($user->role ?? 'reader') === 'admin';

        $post = BlogPost::create([
            'user_id'      => $user->id,
            'category_id'  => $request->category_id,
            'title'        => $request->title,
            'slug'         => Str::slug($request->title),
            'content'      => $request->content,
            'excerpt'      => $request->excerpt ?? Str::limit(strip_tags($request->content), 160),
            'thumbnail'    => $thumbnailPath,
            'status'       => $isAdmin ? 'published' : 'draft',
            'published_at' => $isAdmin ? now() : null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Blog post created successfully.',
            'data'    => $post->load(['author:id,name', 'category:id,name']),
        ], 201);
    }

    /**
     * Display a single post
     */
    public function show(BlogPost $post)
    {
        // If post is not published, only owner or admin may view it
        if ($post->status !== 'published') {
            if (!Auth::check() || (Auth::id() !== $post->user_id && Auth::user()->role !== 'admin')) {
                return response()->json([
                    'status' => 'fail',
                    'message' => 'This post is not published.',
                ], 403);
            }
        }

        return response()->json([
            'status' => 'success',
            'data'   => $post->load(['author:id,name', 'category:id,name']),
        ]);
    }

    /**
     * Update a post
     */
    public function update(Request $request, BlogPost $post)
    {
       // GET THE LOGGED-IN USER — THIS IS THE KEY LINE
    $user = Auth::user();

    // If no user → token invalid or Sanctum not loaded
    if (!$user) {
        return response()->json([
            'status'  => 'fail',
            'message' => 'Unauthenticated. Check Sanctum middleware in bootstrap/app.php',
        ], 401);
    }

    // DEBUG — REMOVE THIS LATER (optional)
    // dd([
    //     'auth_user_id'    => $user->id,
    //     'auth_user_role'  => $user->role,
    //     'post_owner_id'   => $post->user_id,
    //     'is_owner'        => $user->id === $post->user_id,
    //     'is_admin'        => $user->role === 'admin',
    // ]);

    // OWNERSHIP CHECK: Only owner OR admin can edit
    if ($user->id !== $post->user_id && $user->role !== 'admin') {
        return response()->json([
            'status'  => 'fail',
            'message' => 'Unauthorized. You do not own this post.',
        ], 403);
    }

    // Validation
    $validator = Validator::make($request->all(), [
        'title'       => 'sometimes|required|string|max:255',
        'content'     => 'sometimes|required|string',
        'category_id' => 'sometimes|required|numeric|exists:blog_categories,id',
        'thumbnail'   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:3048',
        'status'      => 'sometimes|in:draft,published',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'status'  => 'fail',
            'errors'  => $validator->errors(),
        ], 422);
    }

    $data = $request->only(['title', 'content', 'category_id', 'status']);

    // Handle thumbnail
    if ($request->hasFile('thumbnail')) {
        if ($post->thumbnail) {
            Storage::disk('public')->delete($post->thumbnail);
        }
        $data['thumbnail'] = $request->file('thumbnail')->store('posts', 'public');
    }

    // Update slug
    if ($request->filled('title')) {
        $data['slug'] = Str::slug($request->title);
    }

    // Only admin can publish
    if ($request->status === 'published' && $post->status !== 'published' && $user->role === 'admin') {
        $data['published_at'] = now();
    }

    $post->update($data);

    return response()->json([
        'status'  => 'success',
        'message' => 'Post updated successfully.',
        'data'    => $post->fresh()->load(['author:id,name', 'category:id,name']),
    ]);
    }

    /**
     * Delete a post
     */
    public function destroy(BlogPost $post)
    {
        $user = Auth::user();

    // This should never happen with route model binding + auth:sanctum,
    // but we keep it for defense in depth
    if (!$user) {
        return response()->json([
            'status'  => 'fail',
            'message' => 'Unauthenticated.',
        ], 401);
    }

    // Ownership + Admin check
    if ($user->id !== $post->user_id && !$user->isAdmin()) {
        return response()->json([
            'status'  => 'fail',
            'message' => 'Unauthorized. You cannot delete this post.',
        ], 403);
    }

    // SAFE THUMBNAIL DELETION — THIS WAS THE BUG
    if ($post->thumbnail && Storage::disk('public')->exists($post->thumbnail)) {
        Storage::disk('public')->delete($post->thumbnail);
    }

    // Delete the post from database
    $post->delete();

    return response()->json([
        'status'  => 'success',
        'message' => 'Post deleted successfully.',
    ], 200);
    }
}
