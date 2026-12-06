package com.example.vonic

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.lifecycle.lifecycleScope
import com.example.vonic.databinding.ActivityHistoryBinding
import kotlinx.coroutines.launch
import kotlin.math.ceil
import kotlin.math.max

class HistoryActivity : AppCompatActivity() {

    private lateinit var binding: ActivityHistoryBinding
    private var historyList: List<VoteHistory> = emptyList()
    private var currentPage = 1
    private var maxPages = 1
    private val pageSize = 3

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        if (TokenStore.load(this) == null) {
            startActivity(Intent(this, LoginActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            })
            finish()
            return
        }

        binding = ActivityHistoryBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()
        setupHeader()
        setupPagination()
        setupBottomNavigation()
        loadData()
    }

    override fun onResume() {
        super.onResume()
        if (TokenStore.load(this) != null) {
            loadData()
        }
    }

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
        val prefs = getSharedPreferences("vonic_prefs", MODE_PRIVATE)
        val userName = prefs.getString("user_name", "Pengguna") ?: "Pengguna"
        binding.tvUserName.text = formatDisplayName(userName)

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

        binding.userProfileChip.setOnClickListener {
            toggleProfileDropdown()
        }

        binding.menuProfile.setOnClickListener {
            hideProfileDropdown()
            startActivity(Intent(this, ProfileActivity::class.java))
        }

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
                    TokenStore.clear(this@HistoryActivity)
                    getSharedPreferences("vonic_prefs", MODE_PRIVATE).edit().clear().apply()
                    val intent = Intent(this@HistoryActivity, LoginActivity::class.java).apply {
                        flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                    }
                    startActivity(intent)
                    finish()
                }
            }
        }

        binding.scrollView.setOnTouchListener { _, _ ->
            if (binding.profileDropdownCard.visibility == View.VISIBLE) {
                hideProfileDropdown()
            }
            false
        }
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
                        activity = this@HistoryActivity,
                        title = "Notifikasi (${res.unreadCount} belum dibaca)",
                        message = msg,
                        showMarkRead = res.unreadCount > 0
                    ) {
                        lifecycleScope.launch {
                            VonicRepository.markAllNotificationsRead()
                            VonicDialog.showFlash(
                                activity = this@HistoryActivity,
                                message = "Semua notifikasi ditandai sudah dibaca.",
                                type = VonicDialog.FlashType.SUCCESS
                            )
                        }
                    }
                }
                .onFailure {
                    VonicDialog.showNotifications(
                        activity = this@HistoryActivity,
                        title = "Notifikasi",
                        message = "Gagal memuat notifikasi dari server."
                    )
                }
        }
    }

    private fun loadData() {
        lifecycleScope.launch {
            VonicRepository.me().onSuccess { user ->
                val displayName = user.name?.takeIf { it.isNotBlank() } ?: user.email
                binding.tvUserName.text = formatDisplayName(displayName)
            }

            VonicRepository.history()
                .onSuccess { list ->
                    historyList = list
                    maxPages = max(1, ceil(list.size / pageSize.toDouble()).toInt())
                    if (currentPage > maxPages) currentPage = maxPages
                    renderCurrentPage()
                }
                .onFailure {
                    historyList = emptyList()
                    maxPages = 1
                    currentPage = 1
                    renderCurrentPage()
                    binding.tvHistoryEmpty.text = "Gagal memuat riwayat voting dari server."
                }
        }
    }

    private fun renderCurrentPage() {
        updatePaginationUI()

        if (historyList.isEmpty()) {
            binding.tvHistoryEmpty.visibility = View.VISIBLE
            binding.tvHistoryEmpty.text = "Belum ada riwayat voting."
            binding.historyCard1.visibility = View.GONE
            binding.historyCard2.visibility = View.GONE
            binding.historyCard3.visibility = View.GONE
            return
        }

        binding.tvHistoryEmpty.visibility = View.GONE
        val start = (currentPage - 1) * pageSize
        val pageItems = historyList.drop(start).take(pageSize)

        bindCardSlot(
            item = pageItems.getOrNull(0),
            card = binding.historyCard1,
            tvTitle = binding.tvHistoryTitle1,
            tvPeriod = binding.tvHistoryPeriod1,
            tvStatus = binding.tvHistoryParticipants1,
            btnView = binding.btnViewHistory1
        )
        bindCardSlot(
            item = pageItems.getOrNull(1),
            card = binding.historyCard2,
            tvTitle = binding.tvHistoryTitle2,
            tvPeriod = binding.tvHistoryPeriod2,
            tvStatus = binding.tvHistoryParticipants2,
            btnView = binding.btnViewHistory2
        )
        bindCardSlot(
            item = pageItems.getOrNull(2),
            card = binding.historyCard3,
            tvTitle = binding.tvHistoryTitle3,
            tvPeriod = binding.tvHistoryPeriod3,
            tvStatus = binding.tvHistoryParticipants3,
            btnView = binding.btnViewHistory3
        )
    }

    private fun bindCardSlot(
        item: VoteHistory?,
        card: View,
        tvTitle: TextView,
        tvPeriod: TextView,
        tvStatus: TextView,
        btnView: View
    ) {
        if (item == null) {
            card.visibility = View.GONE
            return
        }
        card.visibility = View.VISIBLE
        val title = item.periodePolling?.title ?: "Periode #${item.pollId}"
        val destName = item.paketWisata?.name ?: "-"
        val shirtName = item.desainKaos?.name ?: "-"
        val sizesText = item.detailUkuran
            ?.joinToString(", ") { "${it.ukuranKaos?.kodeUkuran ?: "-"} (${it.jumlah})" }
            ?.takeIf { it.isNotBlank() } ?: "-"
        val start = item.periodePolling?.startDate
        val end = item.periodePolling?.endDate
        val periodRange = when {
            !start.isNullOrBlank() && !end.isNullOrBlank() -> "$start s/d $end"
            !start.isNullOrBlank() -> start
            !end.isNullOrBlank() -> end
            else -> "-"
        }

        tvTitle.text = title
        tvPeriod.text = periodRange
        tvStatus.text = item.periodePolling?.status?.replaceFirstChar { it.uppercase() } ?: "Selesai"

        btnView.setOnClickListener {
            VonicDialog.showVoteResult(
                activity = this,
                eventTitle = title,
                destination = destName,
                details = "${item.paketWisata?.lokasi ?: "-"} • Kelompok: ${item.pilihanKelompok ?: "-"}\nSubmit: ${item.votedAt ?: "-"}",
                shirtChoice = "$shirtName (Ukuran: $sizesText)",
                participants = item.periodePolling?.status ?: "Selesai",
                rating = item.paketWisata?.rating?.toString() ?: "-"
            )
        }
    }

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

    private fun setupPagination() {
        updatePaginationUI()

        binding.btnPrevPage.setOnClickListener {
            if (currentPage > 1) {
                currentPage--
                renderCurrentPage()
                binding.scrollView.smoothScrollTo(0, 0)
            } else {
                Toast.makeText(this, "Anda sudah berada di halaman pertama.", Toast.LENGTH_SHORT).show()
            }
        }

        binding.btnNextPage.setOnClickListener {
            if (currentPage < maxPages) {
                currentPage++
                renderCurrentPage()
                binding.scrollView.smoothScrollTo(0, 0)
            } else {
                Toast.makeText(this, "Anda sudah berada di halaman terakhir.", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun updatePaginationUI() {
        binding.tvPageBadge.text = "$currentPage/$maxPages"
        binding.btnPrevPage.alpha = if (currentPage <= 1) 0.5f else 1.0f
        binding.btnNextPage.alpha = if (currentPage >= maxPages) 0.5f else 1.0f
    }

    private fun setupBottomNavigation() {
        binding.navBeranda.setOnClickListener {
            finish()
        }

        binding.navRiwayat.setOnClickListener {
            binding.scrollView.smoothScrollTo(0, 0)
        }
    }
}
