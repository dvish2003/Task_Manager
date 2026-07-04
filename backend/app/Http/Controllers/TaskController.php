<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        
        $query = Task::where('user_id', $user->id);

        if ($request->has('status') && in_array($request->status, ['pending', 'completed'])) {
            $query->where('status', $request->status);
        }

        $tasks = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Tasks retrieved successfully',
            'data' => TaskResource::collection($tasks)
        ]);
    }

    public function store(TaskRequest $request): JsonResponse
    {
        $user = Auth::guard('api')->user();

        $task = Task::create([
            'user_id' => $user->id,
            'title' => $request->title,
            'description' => $request->description,
            'status' => $request->status ?? 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Task created successfully',
            'data' => new TaskResource($task)
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $task = Task::where('user_id', $user->id)->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Task retrieved successfully',
            'data' => new TaskResource($task)
        ]);
    }

    public function update(TaskRequest $request, $id): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $task = Task::where('user_id', $user->id)->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found'
            ], 404);
        }

        $task->update([
            'title' => $request->title,
            'description' => $request->description,
            'status' => $request->status ?? $task->status,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Task updated successfully',
            'data' => new TaskResource($task)
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $task = Task::where('user_id', $user->id)->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found'
            ], 404);
        }

        $task->delete();

        return response()->json([
            'success' => true,
            'message' => 'Task deleted successfully'
        ]);
    }

    public function complete($id): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $task = Task::where('user_id', $user->id)->find($id);

        if (!$task) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found'
            ], 404);
        }

        $newStatus = ($task->status === 'completed') ? 'pending' : 'completed';
        $task->update(['status' => $newStatus]);

        return response()->json([
            'success' => true,
            'message' => 'Task status updated successfully',
            'data' => new TaskResource($task)
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        $keyword = $request->query('keyword');

        if (empty($keyword)) {
            $tasks = Task::where('user_id', $user->id)->orderBy('created_at', 'desc')->get();
        } else {
            $tasks = Task::where('user_id', $user->id)
                ->where(function ($query) use ($keyword) {
                    $query->where('title', 'like', '%' . $keyword . '%')
                          ->orWhere('description', 'like', '%' . $keyword . '%');
                })
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return response()->json([
            'success' => true,
            'message' => 'Tasks search completed successfully',
            'data' => TaskResource::collection($tasks)
        ]);
    }
}
