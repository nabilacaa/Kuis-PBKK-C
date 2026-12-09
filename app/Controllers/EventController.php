<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class EventController extends BaseController
{
    public function index(): string
    {
        (new BookingService())->releaseExpiredBookings();

        $keyword    = trim((string) $this->request->getGet('q'));
        $categoryId = (int) $this->request->getGet('category');

        return view('public/events', [
            'title'      => 'Jelajahi Acara – TIKETIN',
            'categories' => (new EventCategoryModel())->orderBy('category_name', 'ASC')->findAll(),
            'events'     => (new EventModel())->getPublishedCatalog($keyword, $categoryId),
            'keyword'    => $keyword,
            'categoryId' => $categoryId,
        ]);
    }

    public function show(string $slug): string
    {
        $event = (new EventModel())->findBySlugWithDetails($slug);
        if ($event === null || ($event['status'] !== 'published' && ! in_array((string) session()->get('role'), ['admin', 'organizer'], true))) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        (new BookingService())->releaseExpiredBookings((int) $event['id']);
        $tickets = (new TicketCategoryModel())->getByEvent((int) $event['id'], true);

        return view('public/event_detail', [
            'title'   => $event['event_name'] . ' – TIKETIN',
            'event'   => $event,
            'tickets' => $tickets,
        ]);
    }

    public function adminIndex(): string
    {
        $role   = (string) session()->get('role');
        $userId = (int) session()->get('user_id');

        $db      = \Config\Database::connect();
        $builder = $db->table('events e')
            ->select('e.*, ec.category_name, u.name AS organizer_name')
            ->join('event_categories ec', 'ec.id = e.category_id', 'left')
            ->join('users u', 'u.id = e.organizer_id', 'left')
            ->where('e.deleted_at IS NULL', null, false);

        if ($role === 'organizer') {
            $builder->where('e.organizer_id', $userId);
        }

        $events = $builder->orderBy('e.id', 'DESC')->get()->getResultArray();

        return view('admin/events/index', [
            'title'  => 'Kelola Acara – TIKETIN',
            'events' => $events,
        ]);
    }

    public function create(): string
    {
        return view('admin/events/form', [
            'title'      => 'Tambah Acara – TIKETIN',
            'event'      => null,
            'categories' => (new EventCategoryModel())->orderBy('category_name', 'ASC')->findAll(),
            'organizers' => (new UserModel())->getAllWithRoles('', 'organizer'),
            'action'     => site_url('admin/events'),
            'method'     => 'POST',
        ]);
    }

    public function store(): RedirectResponse
    {
        $rules = [
            'event_name'  => 'required|min_length[3]|max_length[180]',
            'category_id' => 'required|integer|greater_than[0]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|min_length[2]|max_length[150]',
            'address'     => 'required|min_length[5]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterPath = $this->handlePosterUpload();
        if ($posterPath === false) {
            return redirect()->back()->withInput()->with('error', 'Poster harus berupa JPG, PNG, atau WEBP (maks 2 MB).');
        }

        $role        = (string) session()->get('role');
        $organizerId = $role === 'organizer'
            ? (int) session()->get('user_id')
            : ((int) $this->request->getPost('organizer_id') ?: (int) session()->get('user_id'));

        $name    = trim((string) $this->request->getPost('event_name'));
        $slug    = url_title($name, '-', true) . '-' . bin2hex(random_bytes(3));
        $eventId = (new EventModel())->insert([
            'organizer_id' => $organizerId,
            'category_id'  => (int) $this->request->getPost('category_id'),
            'event_name'   => $name,
            'slug'         => $slug,
            'description'  => trim((string) $this->request->getPost('description')) ?: null,
            'poster'       => $posterPath ?: '/assets/poster-placeholder.svg',
            'event_date'   => (string) $this->request->getPost('event_date'),
            'start_time'   => (string) $this->request->getPost('start_time'),
            'end_time'     => (string) $this->request->getPost('end_time'),
            'venue'        => trim((string) $this->request->getPost('venue')),
            'address'      => trim((string) $this->request->getPost('address')),
            'status'       => (string) $this->request->getPost('status'),
        ], true);

        $this->logActivity('create_event', 'Menambahkan acara: ' . $name . ' (ID ' . $eventId . ')');

        return redirect()->to('/admin/events')->with('success', 'Acara "' . $name . '" berhasil dibuat.');
    }

    public function edit(int $id): string
    {
        $event = $this->findAuthorizedEvent($id);

        return view('admin/events/form', [
            'title'      => 'Edit Acara – TIKETIN',
            'event'      => $event,
            'categories' => (new EventCategoryModel())->orderBy('category_name', 'ASC')->findAll(),
            'organizers' => (new UserModel())->getAllWithRoles('', 'organizer'),
            'action'     => site_url('admin/events/' . $id),
            'method'     => 'PUT',
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $event = $this->findAuthorizedEvent($id);

        $rules = [
            'event_name'  => 'required|min_length[3]|max_length[180]',
            'category_id' => 'required|integer|greater_than[0]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required',
            'end_time'    => 'required',
            'venue'       => 'required|min_length[2]|max_length[150]',
            'address'     => 'required|min_length[5]',
            'status'      => 'required|in_list[draft,published,archived]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $posterPath = $this->handlePosterUpload();
        if ($posterPath === false) {
            return redirect()->back()->withInput()->with('error', 'Poster harus berupa JPG, PNG, atau WEBP (maks 2 MB).');
        }

        $name = trim((string) $this->request->getPost('event_name'));
        $data = [
            'category_id' => (int) $this->request->getPost('category_id'),
            'event_name'  => $name,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'event_date'  => (string) $this->request->getPost('event_date'),
            'start_time'  => (string) $this->request->getPost('start_time'),
            'end_time'    => (string) $this->request->getPost('end_time'),
            'venue'       => trim((string) $this->request->getPost('venue')),
            'address'     => trim((string) $this->request->getPost('address')),
            'status'      => (string) $this->request->getPost('status'),
        ];

        if (is_string($posterPath) && $posterPath !== '') {
            $data['poster'] = $posterPath;
        }

        (new EventModel())->update($id, $data);
        $this->logActivity('update_event', 'Memperbarui acara: ' . $name);

        return redirect()->to('/admin/events')->with('success', 'Acara "' . $name . '" berhasil diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $event = $this->findAuthorizedEvent($id);

        (new EventModel())->update($id, ['status' => 'archived']);
        (new EventModel())->delete($id); // Soft delete

        $this->logActivity('archive_event', 'Mengarsipkan acara: ' . $event['event_name']);

        return redirect()->to('/admin/events')->with('success', 'Acara "' . $event['event_name'] . '" berhasil diarsipkan.');
    }

    public function categories(): string
    {
        $categories = (new EventCategoryModel())->orderBy('category_name', 'ASC')->findAll();

        return view('admin/categories/index', [
            'title'      => 'Kategori Acara – TIKETIN',
            'categories' => $categories,
        ]);
    }

    public function storeCategory(): RedirectResponse
    {
        $rules = [
            'category_name' => 'required|min_length[3]|max_length[100]|is_unique[event_categories.category_name]',
            'description'   => 'permit_empty|max_length[1000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('category_name'));
        (new EventCategoryModel())->insert([
            'category_name' => $name,
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to('/admin/categories')->with('success', 'Kategori "' . $name . '" berhasil ditambahkan.');
    }

    public function deleteCategory(int $id): RedirectResponse
    {
        $used = \Config\Database::connect()->table('events')->where('category_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('/admin/categories')->with('error', 'Kategori masih dipakai oleh ' . $used . ' acara.');
        }

        (new EventCategoryModel())->delete($id);

        return redirect()->to('/admin/categories')->with('success', 'Kategori berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function findAuthorizedEvent(int $id): array
    {
        $event = (new EventModel())->find($id);
        if (! is_array($event)) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        if ((string) session()->get('role') === 'organizer' && (int) $event['organizer_id'] !== (int) session()->get('user_id')) {
            throw PageNotFoundException::forPageNotFound('Anda tidak memiliki akses ke acara ini.');
        }

        return $event;
    }

    /**
     * @return string|false|null
     */
    private function handlePosterUpload(): string|false|null
    {
        $file = $this->request->getFile('poster');
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (! $file->isValid()) {
            return false;
        }

        $ext  = strtolower($file->getClientExtension());
        $mime = $file->getMimeType();
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)
            || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $file->getSize() > 2097152
            || @getimagesize($file->getTempName()) === false) {
            return false;
        }

        $dir = FCPATH . 'uploads/posters';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($dir, $newName);

        return '/uploads/posters/' . $newName;
    }
}
