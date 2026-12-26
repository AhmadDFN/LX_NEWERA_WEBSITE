# Snapshot IMP-00 · feat/astra-shell

HEAD dan origin/main sesudah fetch: `5bd5a03865e64dc7f89b732d5a66edac53fda970`. main lokal 5588dcf tertinggal 117 commit. Tidak ada staging. Marker public/lx-build/release.json:2 `43db1120c0ee0ee5924d8378dc435c65d4ec6784` bukan bukti produksi. Arsip privat eksternal `IMP-00-5bd5a03/working-tree.zip` SHA-256 `f8b0c25718515be900de4d07a37b3bbdfaebcf8e03c752735407b16e1080c85f` berisi 25 file M dan 8 file baru, bukan seluruh repo. Pulihkan hanya pada checkout terpisah di HEAD tersebut, cocokkan baseline.json sebelum menyalin, jangan timpa pekerjaan berjalan. Simpan arsip di luar Git.

|Status|File|SHA-256 byte lokal|
|---|---|---|
|M|app/Http/Controllers/DashboardController.php|2a0264c285aa283eddbb5325e7895dce71d7695eebb1334648e3337627d5c7ca|
|M|app/Http/Controllers/Public/HomeController.php|0f6dc6cbaf52435b20f8ba2e905f0ef48842c04a72f01764269069e95d4d3bbf|
|M|app/Http/Controllers/Public/RosterController.php|3710b096e39f61d98594dce0ef7951f417198c9def044f1b6b5e31ea76915627|
|M|app/Http/Controllers/ScrimOverviewController.php|ceb85f5807ad45d917817098cfb95a277f88e912ddc4aa2fcd82b0ed0f3340d1|
|M|app/Http/Controllers/Settings/ProfileController.php|f7a444450f3cde497152595b55a9204372331fd8c109aa056d798f9deb0e5109|
|M|app/Http/Middleware/HandleInertiaRequests.php|a5c59f8d934bde1f3131800b4a36262f1752e7d983d221c5b7da882a24192b6f|
|M|app/Services/RosterData.php|c301680242bd5ccbdb23d87fe54501c28ccd7cd597ec77739763f052d1d9726f|
|M|resources/css/app.css|e4cdc4e6ba7811098e870af4432edd3e6e7715f0bad795ec16d46fd226a8fbca|
|M|resources/js/components/RosterTabs.svelte|64fdd81f5d99bd9fd4d85d432839d196a67f183b7b70cf1e6699b38f4a33d944|
|M|resources/js/components/scrims/ScrimAdminTabs.svelte|d9f54781d8ba5d5e6bc42c7042b24a94498b356c8ca681d7761a3c41aee5719c|
|M|resources/js/layouts/app/AppNexusLayout.svelte|274d43f91b9ea52c0f0d54efef0fae662cdff91b5d82c620231b0b093ba9485a|
|M|resources/js/pages/Calendar/Index.svelte|75bf31efa7ecc7183d54d3fc19afaec8f41b5b655691711d057383a82751e314|
|M|resources/js/pages/Dashboard.svelte|225159e0f63110818105b776d9f8e0b3bc8d9b9f4fc155264c62e956893f539b|
|M|resources/js/pages/Roster/Index.svelte|44ecaacb83cfa63514ea8b317f21bde35a3cec4c9afe3a22b59de8644f754d19|
|M|resources/js/pages/Roster/Workspace.svelte|dd242de36e76d4a0f435af37256c28222a16bc9c60dbab4e54e7bbbf07532a55|
|M|resources/js/pages/Scrim/Overview.svelte|b704c02c0c6ad366f3c810d25f6e34770351b6328445013a318493c9108f3e5b|
|M|resources/js/pages/admin/Roster.svelte|431337e63f53d4598ac0d4f2682f2c118b650c5deb39971b09359188be9519f2|
|M|resources/js/pages/admin/ScrimBuilder.svelte|0c1d824bb13a4bddc703f6c44b193c93c1b1cbc18c1aacd866a0be33a8c3232e|
|M|resources/js/pages/admin/ScrimNegotiationBoard.svelte|2ee9103085f0551377e1ecc8f035c5cc9ebd51df145c0258cbe37381f675dc30|
|M|resources/js/pages/admin/ScrimRecords.svelte|aca40d141d43b878179a5abd9b8255d8f8bb6c05982e4876847a0f9353cc0d9c|
|M|resources/js/pages/admin/System.svelte|8717cf949d49d2d06473c2bb93345815793655304f511a628a7b2d70eb49aef1|
|M|routes/web.php|71173535a2d0e0bf05a2b0e6683edb55319f5f300219502b16201169ccf8c3ac|
|M|tests/Browser/scrim_builder_qa.py|806848b58627687678ee1a693264c440030a3717ed58c13e16ef8eb6421b8971|
|M|tests/Feature/Phase2B/ScrimAuthorizationTest.php|613b2af92b16aecedc6a3d328e17137bf3021eda54444423bcc9d5ccfd35a60c|
|M|vite.config.ts|a61bf5f9473b155bd6561da0f395a3296e464d08f832609d8ca818718a5a7dfb|
|??|app/Http/Controllers/ScrimRsvpController.php|e0347034f1caf8b8235c186ea83ce6ac205d279611ae939165a4c79987e11dc8|
|??|database/migrations/2026_12_29_000001_create_scrim_rsvps_table.php|b487f6221daafb73f9e6c1529dca979f1f1a9dba38e5616eb7e66807f2e0d852|
|??|resources/js/components/RosterCategories.svelte|f77a3052f74fab661af546b0eb3982d5dcdf3c7d5d7bd7a6fc874fb2a2ef3852|
|??|resources/js/components/scrims/LiveRsvp.svelte|c1136b40ef47fda7d618890bf82bb5d99b8c4598bbd5a6220b991193abdb406c|
|??|resources/js/pages/BattleRecords/Index.svelte|ee6cddf880a88ff3c182ff45b17a72921a3d26c5894d89ad2ceea45b9dc59f66|
|??|tests/Feature/BattleRecordsTest.php|38491efd99b7452e2e95a46d7306a79071ed5b407b92d2210b19803f042279c0|
|??|tests/Feature/RosterPrivacyTest.php|05b7fb5328a9d52a01b904bcdc80f9bc760c55533f9eb62e978419a2074d671a|
|??|tests/Feature/ScrimRsvpTest.php|e6c599a5666d8957122fb47b1655642419fa0814d9a746e79b4f8ab7007ce0c8|
|Referensi|docs/design/lx-nexus-preview.html|d600ca03e8205571a8fa50ca5e5b49483c4a45bca1e2ba613ee356d3c6a7de8c|
|Referensi|docs/design/LX_NEXUS_DESIGN_HANDOFF.md|dd2c19c6083b1d72d8e801e800aea3d35b8639f9c211434b98b6a9f42da8ecf2|
