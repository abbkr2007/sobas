<x-app-layout title="Applicant account" :assets="$assets ?? []">
    <div class="container py-6">
        <h2 class="text-xl font-semibold mb-4">Bulk Create Users</h2>

        <form action="" method="POST" class="max-w-md">
            @csrf

            <div class="mb-4">
                <label for="count" class="block text-sm font-medium text-gray-700 mb-1">
                    Number of Users to Create
                </label>
                <input 
                    type="number" 
                    name="count" 
                    id="count" 
                    class="form-control w-full" 
                    placeholder="Enter number of users" 
                    min="1" 
                    max="1000" 
                    required
                >
            </div>

            <button type="submit" class="btn btn-success">
                Create Users
            </button>
        </form>
    </div>
</x-app-layout>
