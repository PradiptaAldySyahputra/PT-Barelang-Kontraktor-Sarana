{{--
  Wadah tiga menu monitoring SPK (Status / Tagihan / Selesai).
  Header tab navigasi dipakai bersama dengan List SPK (konsisten).
--}}
<x-layouts.app :judul="$judul" :keterangan="$keterangan">

  @include('spk.partials.tabs-navigasi', ['aktif' => $mode])

  <livewire:spk.monitoring-table :mode="$mode" />
</x-layouts.app>
