package com.example.vonic

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.ImageView
import android.widget.LinearLayout
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.text.HtmlCompat
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.interpolator.view.animation.FastOutSlowInInterpolator
import androidx.lifecycle.lifecycleScope
import androidx.transition.ChangeBounds
import androidx.transition.Fade
import androidx.transition.TransitionManager
import androidx.transition.TransitionSet
import com.example.vonic.databinding.ActivityMainBinding
import kotlinx.coroutines.launch

class MainActivity : AppCompatActivity() {

    private lateinit var binding: ActivityMainBinding
    private enum class MainPollState {
        NO_POLL,
        ACTIVE,
        VOTED,
        COUNTING,
        RESULT
    }

    private var activePollId: Int? = null
    private var currentMainPoll: Poll? = null
    private var currentPollState: MainPollState = MainPollState.NO_POLL
    private var hasVoted = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        if (TokenStore.load(this) == null) {
            startActivity(Intent(this, LoginActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            })
            finish()
            return
        }

        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()
        setupHeader()
        setupActivePoll()
        setupFaqAccordion()
        setupHistorySection()
        setupBottomNavigation()
        loadDashboardData()
    }

    override fun onResume() {
        super.onResume()
        if (TokenStore.load(this) != null) {
            loadDashboardData()
        }
    }

    private fun loadDashboardData() {
        loadUserProfile()
        loadActivePoll()
        loadRecentHistory()
    }

    private fun loadUserProfile() {
        lifecycleScope.launch {
            VonicRepository.me().onSuccess { user ->
                val displayName = user.name?.takeIf { it.isNotBlank() } ?: user.email
                binding.tvUserName.text = formatDisplayName(displayName)
                getSharedPreferences("vonic_prefs", MODE_PRIVATE).edit()
                    .putString("user_name", displayName)
                    .putString("user_email", user.email)
                    .apply()
            }
        }
    }

    private fun loadActivePoll() {
        lifecycleScope.launch {
            VonicRepository.polls()
                .onSuccess { polls ->
                    val active = polls.firstOrNull {
                        it.status.equals("aktif", true) || it.status.equals("active", true)
                    }
                    val counting = polls.firstOrNull {
                        val st = it.status?.lowercase().orEmpty()
                        st in listOf("perhitungan", "menunggu", "proses", "ditutup") ||
                            (st == "selesai" && it.isPublic != true)
                    }
                    val finishedWithResult = polls.firstOrNull {
                        it.status.equals("selesai", true) && it.isPublic == true
                    }

                    val targetPoll = active ?: counting ?: finishedWithResult
                    if (targetPoll == null) {
                        renderMainPollState(MainPollState.NO_POLL, null)
                        return@onSuccess
                    }

                    if (active != null) {
                        renderMainPollState(MainPollState.ACTIVE, active)
                        VonicRepository.pollPilihan(active.id).onSuccess { pilihanData ->
                            hasVoted = pilihanData.sudahMemilih
                            renderMainPollState(
                                if (hasVoted) MainPollState.VOTED else MainPollState.ACTIVE,
                                active
                            )
                        }
                    } else if (counting != null) {
                        renderMainPollState(MainPollState.COUNTING, counting)
                    } else {
                        renderMainPollState(MainPollState.RESULT, finishedWithResult)
                    }
                }
                .onFailure {
                    renderMainPollState(MainPollState.NO_POLL, null, isError = true)
                }
        }
    }

    private fun renderMainPollState(state: MainPollState, poll: Poll?, isError: Boolean = false) {
        currentPollState = state
        currentMainPoll = poll
        activePollId = poll?.id

        val participantCount = poll?.totalVoters ?: poll?.partisipasi?.size ?: 0
        val periodText = formatDateRange(poll?.startDate, poll?.endDate)

        when (state) {
            MainPollState.NO_POLL -> {
                hasVoted = false
                binding.tvPollTitle.text = if (isError) "Gagal Memuat Polling" else "Belum Ada Polling"
                binding.tvCountdown.text = if (isError) "Offline" else "Tidak Ada"
                binding.tvCountdown.backgroundTintList = android.content.res.ColorStateList.valueOf(0xFF6D6D6D.toInt())
                binding.llPollBanner.setBackgroundResource(R.drawable.bg_poll_banner_empty)
                binding.tvPollSubtitle.setTextColor(0xFF4A4A4A.toInt())
                binding.tvPollSubtitle.text = if (isError) {
                    "Tidak dapat terhubung ke server Laravel. Periksa koneksi Anda."
                } else {
                    "Saat ini belum ada periode polling yang aktif. Nantikan informasi pemilihan berikutnya."
                }
                binding.tvPollPeriod.text = "-"
                binding.tvParticipants.text = "0"
                binding.tvParticipationStatus.text = "Tidak ada polling"
                binding.ivParticipationCheck.visibility = View.GONE
                binding.btnVoteNow.isEnabled = false
                binding.btnVoteNow.alpha = 0.55f
                binding.tvVoteButtonText.text = "Belum Ada Polling"
                binding.ivVoteButtonArrow.visibility = View.GONE
            }

            MainPollState.ACTIVE -> {
                hasVoted = false
                binding.tvPollTitle.text = poll?.title ?: "-"
                binding.tvCountdown.text = "Aktif"
                binding.tvCountdown.backgroundTintList = android.content.res.ColorStateList.valueOf(0xFFFE2323.toInt())
                binding.llPollBanner.setBackgroundResource(R.drawable.bg_poll_banner_danger)
                binding.tvPollSubtitle.setTextColor(0xFFFFFFFF.toInt())
                binding.tvPollSubtitle.text =
                    "Anda belum mengikuti polling ini. Segera tekan tombol 'Ikuti Voting' untuk memberikan suara Anda."
                binding.tvPollPeriod.text = periodText
                binding.tvParticipants.text = participantCount.toString()
                binding.tvParticipationStatus.text = "Belum mengikuti"
                binding.ivParticipationCheck.visibility = View.GONE
                binding.btnVoteNow.isEnabled = true
                binding.btnVoteNow.alpha = 1.0f
                binding.tvVoteButtonText.text = "Ikuti Voting"
                binding.ivVoteButtonArrow.visibility = View.VISIBLE
            }

            MainPollState.VOTED -> {
                hasVoted = true
                binding.tvPollTitle.text = poll?.title ?: "-"
                binding.tvCountdown.text = "Sudah Memilih"
                binding.tvCountdown.backgroundTintList = android.content.res.ColorStateList.valueOf(0xFF188F00.toInt())
                binding.llPollBanner.setBackgroundResource(R.drawable.bg_poll_banner_success)
                binding.tvPollSubtitle.setTextColor(0xFFFFFFFF.toInt())
                binding.tvPollSubtitle.text =
                    "Terima kasih telah berpartisipasi dalam ${poll?.title ?: "polling ini"}. Hak suara Anda sudah tercatat."
                binding.tvPollPeriod.text = periodText
                binding.tvParticipants.text = participantCount.toString()
                binding.tvParticipationStatus.text = "Sudah memilih"
                binding.ivParticipationCheck.visibility = View.VISIBLE
                binding.btnVoteNow.isEnabled = true
                binding.btnVoteNow.alpha = 0.85f
                binding.tvVoteButtonText.text = "Sudah Memberikan Suara"
                binding.ivVoteButtonArrow.visibility = View.GONE
            }

            MainPollState.COUNTING -> {
                binding.tvPollTitle.text = poll?.title ?: "-"
                binding.tvCountdown.text = "Perhitungan"
                binding.tvCountdown.backgroundTintList = android.content.res.ColorStateList.valueOf(0xFFD97706.toInt())
                binding.llPollBanner.setBackgroundResource(R.drawable.bg_poll_banner_counting)
                binding.tvPollSubtitle.setTextColor(0xFF92400E.toInt())
                binding.tvPollSubtitle.text =
                    "Periode voting telah berakhir. Saat ini suara sedang dalam proses perhitungan dan verifikasi."
                binding.tvPollPeriod.text = periodText
                binding.tvParticipants.text = participantCount.toString()
                binding.tvParticipationStatus.text = "Proses perhitungan"
                binding.ivParticipationCheck.visibility = View.GONE
                binding.btnVoteNow.isEnabled = false
                binding.btnVoteNow.alpha = 0.65f
                binding.tvVoteButtonText.text = "Menunggu Hasil Perhitungan"
                binding.ivVoteButtonArrow.visibility = View.GONE
            }

            MainPollState.RESULT -> {
                binding.tvPollTitle.text = poll?.title ?: "-"
                binding.tvCountdown.text = "Hasil Tersedia"
                binding.tvCountdown.backgroundTintList = android.content.res.ColorStateList.valueOf(0xFF196BEF.toInt())
                binding.llPollBanner.setBackgroundResource(R.drawable.bg_poll_banner_result)
                binding.tvPollSubtitle.setTextColor(0xFF053788.toInt())
                binding.tvPollSubtitle.text =
                    "Hasil voting telah tersedia! Tekan 'Lihat Hasil' untuk melihat destinasi wisata dan desain kaos terpilih."
                binding.tvPollPeriod.text = periodText
                binding.tvParticipants.text = participantCount.toString()
                binding.tvParticipationStatus.text = "Selesai"
                binding.ivParticipationCheck.visibility = View.VISIBLE
                binding.btnVoteNow.isEnabled = true
                binding.btnVoteNow.alpha = 1.0f
                binding.tvVoteButtonText.text = "Lihat Hasil"
                binding.ivVoteButtonArrow.visibility = View.VISIBLE
            }
        }
    }

    private fun loadRecentHistory() {
        lifecycleScope.launch {
            VonicRepository.history()
                .onSuccess { list ->
                    if (list.isEmpty()) {
                        binding.historyCard1.visibility = View.GONE
                        binding.historyCard2.visibility = View.GONE
                        binding.tvHistoryEmpty.visibility = View.VISIBLE
                    } else {
                        binding.tvHistoryEmpty.visibility = View.GONE
                        bindHistoryCard(
                            item = list[0],
                            card = binding.historyCard1,
                            tvTitle = binding.tvHistoryTitle1,
                            tvPeriod = binding.tvHistoryPeriod1,
                            tvStatus = binding.tvHistoryParticipants1,
                            btnView = binding.btnViewHistoryResult1
                        )
                        if (list.size > 1) {
                            bindHistoryCard(
                                item = list[1],
                                card = binding.historyCard2,
                                tvTitle = binding.tvHistoryTitle2,
                                tvPeriod = binding.tvHistoryPeriod2,
                                tvStatus = binding.tvHistoryParticipants2,
                                btnView = binding.btnViewHistoryResult2
                            )
                        } else {
                            binding.historyCard2.visibility = View.GONE
                        }
                    }
                }
                .onFailure {
                    binding.historyCard1.visibility = View.GONE
                    binding.historyCard2.visibility = View.GONE
                    binding.tvHistoryEmpty.visibility = View.VISIBLE
                    binding.tvHistoryEmpty.text = "Gagal memuat riwayat pemilihan."
                }
        }
    }

    private fun bindHistoryCard(
        item: VoteHistory,
        card: View,
        tvTitle: android.widget.TextView,
        tvPeriod: android.widget.TextView,
        tvStatus: android.widget.TextView,
        btnView: View
    ) {
        card.visibility = View.VISIBLE
        val title = item.periodePolling?.title ?: "Periode #${item.pollId}"
        val destName = item.paketWisata?.name ?: "-"
        val shirtName = item.desainKaos?.name ?: "-"
        val sizesText = item.detailUkuran
            ?.joinToString(", ") { "${it.ukuranKaos?.kodeUkuran ?: "-"} (${it.jumlah})" }
            ?.takeIf { it.isNotBlank() } ?: "-"
        val periodRange = formatDateRange(
            item.periodePolling?.startDate,
            item.periodePolling?.endDate
        )

        tvTitle.text = title
        tvPeriod.text = periodRange
        tvStatus.text = item.periodePolling?.status?.replaceFirstChar { it.uppercase() } ?: "Selesai"

        btnView.setOnClickListener {
            VonicDialog.showVoteResult(
                activity = this,
                eventTitle = title,
                destination = destName,
                details = "${item.paketWisata?.lokasi ?: "-"} â€¢ Kelompok: ${item.pilihanKelompok ?: "-"}\nSubmit: ${item.votedAt ?: "-"}",
                shirtChoice = "$shirtName (Ukuran: $sizesText)",
                participants = item.periodePolling?.status ?: "Selesai",
                rating = item.paketWisata?.rating?.toString() ?: "-"
            )
        }
    }

    private fun formatDateRange(start: String?, end: String?): String {
        if (start.isNullOrBlank() && end.isNullOrBlank()) return "-"
        if (start.isNullOrBlank()) return end ?: "-"
        if (end.isNullOrBlank()) return start
        return "$start s/d $end"
    }

    /**
     * Mencegah overlap status bar / camera punch-hole dan gesture navigation bar.
     * Status bar tinggi diterapkan ke top padding headerBar,
     * dan navigation bar tinggi diterapkan ke bottom padding bottomNavigation.
     */
    private fun setupWindowInsets() {
        val originalHeaderPaddingTop = binding.headerBar.paddingTop
        val originalNavPaddingBottom = binding.bottomNavigation.paddingBottom

        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { _, insets ->
            val systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars())
            binding.headerBar.updatePadding(
                top = originalHeaderPaddingTop + systemBars.top
            )
            binding.bottomNavigation.updatePadding(
                bottom = originalNavPaddingBottom + systemBars.bottom
            )
            insets
        }
    }

    private fun setupHeader() {
        TokenStore.load(this)
        val prefs = getSharedPreferences("vonic_prefs", MODE_PRIVATE)
        val userName = prefs.getString("user_name", "Pengguna") ?: "Pengguna"
        binding.tvUserName.text = formatDisplayName(userName)

        // Kunci lebar dropdown secara dinamis agar 100% sama persis dengan lebar chip nama
        binding.userProfileChip.post {
            if (binding.userProfileChip.width > 0) {
                val params = binding.profileDropdownCard.layoutParams
                params.width = binding.userProfileChip.width
                binding.profileDropdownCard.layoutParams = params
            }
        }

        binding.btnNotification.setOnClickListener {
            hideProfileDropdown()
            showNotificationsDialog()
        }

        // Klik pada chip nama/identitas untuk membuka/menutup dropdown Profile & Logout
        binding.userProfileChip.setOnClickListener {
            toggleProfileDropdown()
        }

        // Opsi 1: Profile
        binding.menuProfile.setOnClickListener {
            hideProfileDropdown()
            val intent = Intent(this, ProfileActivity::class.java)
            startActivity(intent)
        }

        // Opsi 2: Log Out
        binding.menuLogout.setOnClickListener {
            hideProfileDropdown()
            VonicDialog.showConfirm(
                activity = this,
                title = "Konfirmasi Keluar",
                message = "Apakah Anda yakin ingin keluar dari akun Vonic?",
                positiveText = "Ya, Keluar",
                negativeText = "Batal",
                isDanger = true
            ) {
                lifecycleScope.launch {
                    VonicRepository.logout()
                    TokenStore.clear(this@MainActivity)
                    getSharedPreferences("vonic_prefs", MODE_PRIVATE).edit().clear().apply()
                    val intent = Intent(this@MainActivity, LoginActivity::class.java).apply {
                        flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                    }
                    startActivity(intent)
                    finish()
                }
            }
        }

        // Menutup dropdown otomatis jika pengguna scroll / klik area konten
        binding.scrollView.setOnTouchListener { _, _ ->
            if (binding.profileDropdownCard.visibility == View.VISIBLE) {
                hideProfileDropdown()
            }
            false
        }
    }

    /**
     * Helper untuk memformat nama tampilan:
     * Menghilangkan gelar (setelah koma), mengambil kata pertama, dan inisial kata terakhir.
     * Contoh: "Melisa Danuar, S.Kom" -> "Melisa D."
     */
    private fun formatDisplayName(fullName: String): String {
        val nameWithoutDegree = fullName.split(",")[0].trim()
        val words = nameWithoutDegree.split("\\s+".toRegex()).filter { it.isNotEmpty() }
        return when {
            words.size >= 2 -> "${words.first()} ${words.last().first().uppercaseChar()}."
            words.size == 1 -> words[0]
            else -> fullName
        }
    }

    private fun toggleProfileDropdown() {
        if (binding.profileDropdownCard.visibility == View.VISIBLE) {
            hideProfileDropdown()
        } else {
            showProfileDropdown()
        }
    }

    private fun showProfileDropdown() {
        // Kunci lebar dropdown secara dinamis agar 100% sama persis dengan lebar chip nama
        if (binding.userProfileChip.width > 0) {
            val params = binding.profileDropdownCard.layoutParams
            params.width = binding.userProfileChip.width
            binding.profileDropdownCard.layoutParams = params
        }

        binding.profileDropdownCard.visibility = View.VISIBLE
        binding.profileDropdownCard.alpha = 0f
        binding.profileDropdownCard.animate().alpha(1f).setDuration(150).start()
        binding.ivUserChevron.animate().rotation(180f).setDuration(150).start()
    }

    private fun hideProfileDropdown() {
        binding.profileDropdownCard.animate()
            .alpha(0f)
            .setDuration(150)
            .withEndAction {
                binding.profileDropdownCard.visibility = View.GONE
            }
            .start()
        binding.ivUserChevron.animate().rotation(0f).setDuration(150).start()
    }

    private fun showNotificationsDialog() {
        lifecycleScope.launch {
            VonicRepository.notifications(limit = 5)
                .onSuccess { res ->
                    val msg = if (res.data.isEmpty()) {
                        "Belum ada notifikasi baru."
                    } else {
                        res.data.joinToString("\n\n") { item ->
                            val badge = if (item.read) "" else "[Baru] "
                            "$badge${item.title}\n${item.message} (${item.time ?: "-"})"
                        }
                    }
                    VonicDialog.showNotifications(
                        activity = this@MainActivity,
                        title = "Notifikasi (${res.unreadCount} belum dibaca)",
                        message = msg,
                        showMarkRead = res.unreadCount > 0
                    ) {
                        lifecycleScope.launch {
                            VonicRepository.markAllNotificationsRead()
                            VonicDialog.showFlash(
                                activity = this@MainActivity,
                                message = "Semua notifikasi ditandai sudah dibaca.",
                                type = VonicDialog.FlashType.SUCCESS
                            )
                        }
                    }
                }
                .onFailure {
                    VonicDialog.showNotifications(
                        activity = this@MainActivity,
                        title = "Notifikasi",
                        message = "Gagal memuat notifikasi dari server."
                    )
                }
        }
    }

    private fun setupActivePoll() {
        binding.btnVoteNow.setOnClickListener {
            when (currentPollState) {
                MainPollState.NO_POLL -> {
                    Toast.makeText(this, "Belum ada polling yang aktif saat ini.", Toast.LENGTH_SHORT).show()
                }
                MainPollState.ACTIVE -> {
                    startActivity(Intent(this, VotingActivity::class.java))
                }
                MainPollState.VOTED -> {
                    VonicDialog.showFlash(
                        activity = this,
                        message = "Anda sudah berpartisipasi pada polling ini. Lihat detail pilihan Anda di halaman Riwayat.",
                        type = VonicDialog.FlashType.INFO
                    )
                }
                MainPollState.COUNTING -> {
                    VonicDialog.showFlash(
                        activity = this,
                        message = "Suara sedang dalam proses perhitungan oleh panitia.",
                        type = VonicDialog.FlashType.INFO
                    )
                }
                MainPollState.RESULT -> {
                    val poll = currentMainPoll ?: return@setOnClickListener
                    showPollResultFromApi(poll)
                }
            }
        }
    }

    private fun showPollResultFromApi(poll: Poll) {
        lifecycleScope.launch {
            VonicRepository.pollHasil(poll.id)
                .onSuccess { data ->
                    val participants = poll.totalVoters ?: poll.partisipasi?.size ?: 0
                    val hasilPaket = (data["hasil_paket_wisata"] as? List<*>)
                        ?.filterIsInstance<Map<*, *>>()
                        .orEmpty()
                    val hasilKaos = (data["hasil_desain_kaos"] as? List<*>)
                        ?.filterIsInstance<Map<*, *>>()
                        .orEmpty()
                    val topPaket = hasilPaket.maxByOrNull { (it["jumlah_suara"] as? Number)?.toInt() ?: 0 }
                    val topKaos = hasilKaos.maxByOrNull { (it["jumlah_suara"] as? Number)?.toInt() ?: 0 }
                    val destName = ((topPaket?.get("paket_wisata") as? Map<*, *>)?.get("nama_destinasi") as? String)
                        ?: "Lihat ringkasan di Riwayat"
                    val kaosName = ((topKaos?.get("desain_kaos") as? Map<*, *>)?.get("nama_desain") as? String)
                        ?: "-"

                    VonicDialog.showVoteResult(
                        activity = this@MainActivity,
                        eventTitle = poll.title,
                        destination = destName,
                        details = "Periode: ${formatDateRange(poll.startDate, poll.endDate)}",
                        shirtChoice = kaosName,
                        participants = "$participants Sivitas",
                        rating = "-"
                    )
                }
                .onFailure {
                    Toast.makeText(this@MainActivity, "Gagal memuat hasil polling", Toast.LENGTH_SHORT).show()
                }
        }
    }

    /**
     * FAQ Dropdown Accordion:
     * Menampilkan dan menyembunyikan box jawaban putih dengan animasi slide/fade halus (AutoTransition 250ms),
     * serta menganimasikan perputaran chevron panah:
     * - Keadaan tertutup: panah menghadap bawah (0 derajat)
     * - Keadaan terbuka: panah menghadap atas (180 derajat)
     */
    private fun setupFaqAccordion() {
        setupAccordionItem(binding.faqHeader1, binding.faqAnswer1, binding.ivFaqChevron1)
        setupAccordionItem(binding.faqHeader2, binding.faqAnswer2, binding.ivFaqChevron2)
        setupAccordionItem(binding.faqHeader3, binding.faqAnswer3, binding.ivFaqChevron3)
        setupAccordionItem(binding.faqHeader4, binding.faqAnswer4, binding.ivFaqChevron4)
    }

    private fun setupAccordionItem(header: View, answerBox: LinearLayout, chevron: ImageView) {
        // Klik pada header pertanyaan untuk membuka/menutup dropdown
        header.setOnClickListener {
            toggleFaqItem(answerBox, chevron)
        }

        // Klik pada box jawaban juga dapat menutup dropdown jika diinginkan
        answerBox.setOnClickListener {
            toggleFaqItem(answerBox, chevron)
        }
    }

    private fun toggleFaqItem(answerBox: LinearLayout, chevron: ImageView) {
        val isCurrentlyExpanded = answerBox.visibility == View.VISIBLE

        // Animasi transisi layout yang sinkron dan super mulus pada contentLayout (mencegah teks Riwayat menimpa)
        val transition = TransitionSet().apply {
            ordering = TransitionSet.ORDERING_TOGETHER
            addTransition(ChangeBounds())
            addTransition(Fade())
            duration = 220
            interpolator = FastOutSlowInInterpolator()
        }
        TransitionManager.beginDelayedTransition(binding.contentLayout, transition)

        if (isCurrentlyExpanded) {
            // Tutup dropdown (naik)
            answerBox.visibility = View.GONE
            chevron.animate().rotation(0f).setDuration(220).start()
        } else {
            // Buka dropdown (turun)
            answerBox.visibility = View.VISIBLE
            chevron.animate().rotation(180f).setDuration(220).start()
        }
    }

    private fun setupHistorySection() {
        binding.btnSeeAllHistory.setOnClickListener {
            startActivity(Intent(this, HistoryActivity::class.java))
        }

    }

    private fun setupBottomNavigation() {
        binding.navBeranda.setOnClickListener {
            binding.scrollView.smoothScrollTo(0, 0)
        }

        binding.navRiwayat.setOnClickListener {
            startActivity(Intent(this, HistoryActivity::class.java))
        }
    }
}

