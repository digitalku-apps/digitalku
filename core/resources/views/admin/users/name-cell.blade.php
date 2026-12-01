<span class="flex items-center gap-3">
    <x-dk::avatar :name="(string) $user->name" :src="\Digitalku\Core\Users\Avatar::url($user)" size="sm" />
    <span class="truncate font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</span>
</span>
