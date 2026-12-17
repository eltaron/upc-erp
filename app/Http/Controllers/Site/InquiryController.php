<?php

namespace App\Http\Controllers\Site;

use App\Erp\ResourceMapper;
use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Inquiry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Website contact form → `inquiries` (+ alerts for sales and the website editor). */
class InquiryController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'company' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:40|required_without:email',
            'email' => 'nullable|email|max:150|required_without:phone',
            'service' => 'nullable|string|max:150',
            'type' => 'nullable|string|max:80',
            'message' => 'required|string|max:5000',
        ]);

        $inquiry = Inquiry::create($data + ['status' => 'new', 'source' => 'website']);

        foreach (['sales', 'editor'] as $role) {
            AppNotification::create([
                'role_slug' => $role,
                'icon' => 'fa-solid fa-inbox',
                'title' => ['ar' => 'رسالة جديدة من الموقع: '.$inquiry->name, 'en' => 'New website inquiry: '.$inquiry->name],
                'link' => 'inquiries',
            ]);
        }

        return response()->json(ResourceMapper::for('inquiries')->toUi($inquiry), 201);
    }
}
