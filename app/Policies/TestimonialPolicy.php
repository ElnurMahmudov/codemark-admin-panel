<?php

namespace App\Policies;

use App\Models\AdminUser;

class TestimonialPolicy
{
    public function viewAny(AdminUser $user): bool
    {
        return $user->hasPermission('testimonial_resource_view');
    }

    public function create(AdminUser $user): bool
    {
        return $user->hasPermission('testimonial_resource_create');
    }

    public function update(AdminUser $user): bool
    {
        return $user->hasPermission('testimonial_resource_update');
    }

    public function reorder(AdminUser $user): bool
    {
        return $this->update($user);
    }

    public function delete(AdminUser $user): bool
    {
        return $user->hasPermission('testimonial_resource_delete');
    }
}
