package com.example.vonic

import android.os.Bundle
import android.view.View
import android.widget.Toast
import android.content.Intent
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import com.example.vonic.databinding.ActivityHistoryBinding

class HistoryActivity : AppCompatActivity() {

    private lateinit var binding: ActivityHistoryBinding
    private var currentPage = 1
    private val maxPages = 6

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityHistoryBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()
        setupHeader()
        setupPagination()
        setupHistoryCards()
        setupBottomNavigation()
    }

    /**
     * Mencegah overlap status bar / camera punch-hole dan gesture navigation bar.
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
        // Format nama ringkas: kata pertama + inisial huruf pertama kata terakhir (Melisa D.)
        binding.tvUserName.text = formatDisplayName("Melisa Danuar, S.Kom")

        // Sinkronisasi lebar dropdown agar selalu sama persis dengan lebar chip nama
        binding.userProfileChip.post {
            if (binding.userProfileChip.width > 0) {
                val params = binding.profileDropdownCard.layoutParams
                params.width = binding.userProfileChip.width
                binding.profileDropdownCard.layoutParams = params
            }
        }

        binding.btnNotification.setOnClickListener {
            hideProfileDropdown()
            AlertDialog.Builder(this)
                .setTitle("Notifikasi")
                .setMessage("Belum ada notifikasi baru untuk pemilihan ini.")
                .setPositiveButton("Tutup", null)
                .show()
        }

        binding.userProfileChip.setOnClickListener {
            toggleProfileDropdown()
        }

        binding.menuProfile.setOnClickListener {
            hideProfileDropdown()
            val intent = Intent(this, ProfileActivity::class.java)
            startActivity(intent)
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
                TokenStore.clear(this)
                val intent = Intent(this, LoginActivity::class.java).apply {
                    flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                }
                startActivity(intent)
                finish()
            }
        }

        binding.scrollView.setOnTouchListener { _, _ ->
            if (binding.profileDropdownCard.visibility == View.VISIBLE) {
                hideProfileDropdown()
            }
            false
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
                updatePaginationUI()
                binding.scrollView.smoothScrollTo(0, 0)
                Toast.makeText(this, "Halaman $currentPage dari $maxPages", Toast.LENGTH_SHORT).show()
            } else {
                Toast.makeText(this, "Anda sudah berada di halaman pertama.", Toast.LENGTH_SHORT).show()
            }
        }

        binding.btnNextPage.setOnClickListener {
            if (currentPage < maxPages) {
                currentPage++
                updatePaginationUI()
                binding.scrollView.smoothScrollTo(0, 0)
                Toast.makeText(this, "Halaman $currentPage dari $maxPages", Toast.LENGTH_SHORT).show()
            } else {
                Toast.makeText(this, "Anda sudah berada di halaman terakhir.", Toast.LENGTH_SHORT).show()
            }
        }
    }

    private fun updatePaginationUI() {
        binding.tvPageBadge.text = "$currentPage/$maxPages"
        binding.btnPrevPage.alpha = if (currentPage == 1) 0.5f else 1.0f
        binding.btnNextPage.alpha = if (currentPage == maxPages) 0.5f else 1.0f
    }

    private fun setupHistoryCards() {
        binding.btnViewHistory1.setOnClickListener {
            VonicDialog.showVoteResult(
                activity = this,
                eventTitle = "Piknik Sivitas DTEDI 2025",
                destination = "Pantai Menganti & Goa Jatijajar",
                details = "Kebumen, Jawa Tengah � Jarak 140 Km � Durasi 2 Hari 1 Malam",
                shirtChoice = "Kaos Desain A (Navy Blue)",
                participants = "200 Sivitas",
                rating = "4.8"
            )
        }

        binding.btnViewHistory2.setOnClickListener {
            VonicDialog.showVoteResult(
                activity = this,
                eventTitle = "Piknik Sivitas DTEDI 2024",
                destination = "Kaliurang Park & Lava Tour Merapi",
                details = "Sleman, D.I. Yogyakarta � Jarak 35 Km � Durasi 1 Hari",
                shirtChoice = "Kaos Desain B (Light Gray)",
                participants = "185 Sivitas",
                rating = "4.7"
            )
        }

        binding.btnViewHistory3.setOnClickListener {
            VonicDialog.showVoteResult(
                activity = this,
                eventTitle = "Piknik Sivitas DTEDI 2023",
                destination = "Pantai Parangtritis & Hutan Pinus Mangunan",
                details = "Bantul, D.I. Yogyakarta � Jarak 45 Km � Durasi 1 Hari",
                shirtChoice = "Kaos Desain A (Hitam)",
                participants = "192 Sivitas",
                rating = "4.6"
            )
        }
    }

    private fun setupBottomNavigation() {
        // Tab Beranda: Kembali ke MainActivity
        binding.navBeranda.setOnClickListener {
            finish()
        }

        // Tab Riwayat: Scroll ke paling atas halaman riwayat ini
        binding.navRiwayat.setOnClickListener {
            binding.scrollView.smoothScrollTo(0, 0)
        }
    }
}

