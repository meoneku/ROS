<x-layouts.app title="Masuk Staf" :brand="$brand" skeleton-variant="staff">
    <div class="min-h-screen flex items-center justify-center px-4 py-10">
        <div class="w-full max-w-md space-y-5">
            <div class="text-center space-y-1">
                <a href="{{ route('home') }}" class="inline-block border-2 border-[#1C1917] bg-[#FFFDF8] px-3 py-1 font-mono text-xs font-bold shadow-[2px_2px_0_0_#1C1917]">
                    &larr; Kembali ke Beranda
                </a>
                <h1 class="pt-3 text-2xl font-bold text-[#1C1917]">{{ $brand['global_name'] }}</h1>
                <p class="text-xs font-bold uppercase tracking-wider text-[#57534E]">Portal Kasir, Pelayan, Dapur &amp; Owner</p>
            </div>

            <x-ui.toast />

            <x-ui.card>
                <form method="POST" action="{{ route('staff.login.submit') }}" class="space-y-4">
                    @csrf
                    <x-ui.input name="email" type="email" label="Email Staf" required autofocus placeholder="nama@ros.test" />
                    <x-ui.input name="password" type="password" label="Kata Sandi" required placeholder="••••••••" />

                    <label class="flex items-center gap-2 text-xs font-bold text-[#1C1917]">
                        <input type="checkbox" name="remember" class="h-4 w-4 border-2 border-[#1C1917]">
                        Ingat sesi masuk saya
                    </label>

                    <x-ui.button type="submit" size="lg" class="w-full">
                        Masuk ke Portal Staf
                    </x-ui.button>
                </form>
            </x-ui.card>

            <x-ui.card variant="sm" class="bg-[#EAE4D7] text-xs space-y-1">
                <p class="font-bold uppercase tracking-wider">Akun Bawaan Seeder (Password: <span class="font-mono">password</span>)</p>
                <p class="font-mono">admin@ros.test : Super Admin (Owner)</p>
                <p class="font-mono">kasir.kemang@ros.test : Kasir Cabang Kemang</p>
                <p class="font-mono">dapur.kemang@ros.test : Dapur Cabang Kemang</p>
                <p class="font-mono">kasir.dago@ros.test : Kasir Cabang Dago</p>
            </x-ui.card>
        </div>
    </div>
</x-layouts.app>
