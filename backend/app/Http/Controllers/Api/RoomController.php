<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\RoomSearchRequest;
use App\Services\RoomCatalogService;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function __construct(private readonly RoomCatalogService $rooms)
    {
    }

    public function index(RoomSearchRequest $request): JsonResponse
    {
        $items = $this->rooms->search($request->validated())->map(static fn ($room) => [
            'id' => $room->Id,
            'room_number' => $room->RoomNumber,
            'tier' => $room->RoomTier,
            'type' => $room->RoomType,
        ]);

        return response()->json(['success' => true, 'data' => $items]);
    }
}
