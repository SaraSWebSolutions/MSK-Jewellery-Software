<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class BusinessSettingController extends Controller
{
    // Stores in project_root/uploads/business/
    // base_path() = the Laravel project root (same level as app/, public/, routes/)
    const UPLOAD_DIR = 'uploads/business';

    public function index()
    {
        $settings = BusinessSetting::getInstance();
        return view('settings.business', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'business_name'    => 'nullable|string|max:255',
            'email'            => 'nullable|email|max:255',
            'phone'            => 'nullable|string|max:30',
            'alternate_phone'  => 'nullable|string|max:30',
            'website'          => 'nullable|url|max:255',
            'address_line1'    => 'nullable|string|max:255',
            'address_line2'    => 'nullable|string|max:255',
            'city'             => 'nullable|string|max:100',
            'state'            => 'nullable|string|max:100',
            'pincode'          => 'nullable|string|max:20',
            'country'          => 'nullable|string|max:100',
            'gstin'            => 'nullable|string|max:20',
            'pan'              => 'nullable|string|max:20',
            'logo'             => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:2048',
            'stamp'            => 'nullable|image|mimes:jpg,jpeg,png,webp,svg|max:2048',
            'invoice_prefix'   => 'nullable|string|max:20',
            'invoice_footer'   => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'currency'         => 'nullable|string|max:10',
            'currency_symbol'  => 'nullable|string|max:10',
            'date_format'      => 'nullable|string|max:30',
            'timezone'         => 'nullable|string|max:60',
        ]);

        // Auto-create  project_root/uploads/business/  if not exists
        $uploadPath = base_path(self::UPLOAD_DIR);
        if (!File::exists($uploadPath)) {
            File::makeDirectory($uploadPath, 0755, true);
        }

        $settings = BusinessSetting::getInstance();
        $data     = $request->except(['_token', 'logo', 'stamp', 'remove_logo', 'remove_stamp']);

        // ── Logo ────────────────────────────────────────────────────────
        if ($request->boolean('remove_logo')) {
            $this->deleteFile($settings->logo);
            $data['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            $this->deleteFile($settings->logo);
            $data['logo'] = $this->saveFile($request->file('logo'), 'logo');
        }

        // ── Stamp ───────────────────────────────────────────────────────
        if ($request->boolean('remove_stamp')) {
            $this->deleteFile($settings->stamp);
            $data['stamp'] = null;
        } elseif ($request->hasFile('stamp')) {
            $this->deleteFile($settings->stamp);
            $data['stamp'] = $this->saveFile($request->file('stamp'), 'stamp');
        }

        $settings->update($data);
        $fresh = $settings->fresh();

        return response()->json([
            'status'    => 'success',
            'message'   => 'Business settings saved! ✅',
            'logo_url'  => $fresh->logo_url,
            'stamp_url' => $fresh->stamp_url,
        ]);
    }

    // ── Save file to project_root/uploads/business/ ─────────────────
    // Returns relative path stored in DB: "uploads/business/logo_1234567890.png"
    private function saveFile($file, string $prefix): string
    {
        $ext      = $file->getClientOriginalExtension();
        $filename = $prefix . '_' . time() . '.' . $ext;
        $file->move(base_path(self::UPLOAD_DIR), $filename);
        return self::UPLOAD_DIR . '/' . $filename;
    }

    // ── Delete old file from project root if exists ──────────────────
    private function deleteFile(?string $relativePath): void
    {
        if ($relativePath && File::exists(base_path($relativePath))) {
            File::delete(base_path($relativePath));
        }
    }
}