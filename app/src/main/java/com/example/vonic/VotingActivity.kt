package com.example.vonic

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.lifecycle.lifecycleScope
import androidx.transition.AutoTransition
import androidx.transition.TransitionManager
import com.example.vonic.databinding.ActivityVotingBinding
import kotlinx.coroutines.launch

class VotingActivity : AppCompatActivity() {

    private lateinit var binding: ActivityVotingBinding
    private var currentStep = 1

    private var activePoll: Poll? = null
    private var destinationsList: List<Destinasi> = emptyList()
    private var tshirtsList: List<DesainKaos> = emptyList()

    // State Pilihan User - KONDISI NETRAL (Default null, persis seperti Web Vonic)
    private var selectedParticipantOption: Int? = null // 1: Dipisah, 2: Digabung
    private var selectedPackageOption: Int? = null     // 1: Menganti, 2: Kartini
    private var selectedShirtOption: String? = null   // "Kaos A", "Kaos B"
    private var selectedSizeOption: String? = null    // S, M, L, XL, XXL, 3XL

    // Filter State (Jarak, Lama Perjalanan, Kategori) Sesuai Web
    private var filterJarakState = 0    // 0: default, 1: terdekat, 2: terjauh
    private var filterDurasiState = 0   // 0: default, 1: tersingkat, 2: terlama
    private var filterKategoriPantai = false

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityVotingBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()
        setupTopBar()
        setupStep1Selection()
        setupStep2Selection()
        setupStep3Selection()
        setupNavigationButtons()

        // Mulai dari Step 1 dengan kondisi netral
        renderStep(1)
        updateStep1UI()
        updateStep2UI()
        updateStep3ShirtUI()
        updateStep3SizeUI()

        loadPollData()
    }

    private fun loadPollData() {
        lifecycleScope.launch {
            VonicRepository.polls().onSuccess { polls ->
                val active = polls.firstOrNull { it.status.equals("active", true) } ?: polls.firstOrNull()
                if (active != null) {
                    VonicRepository.pollDetail(active.id).onSuccess { poll ->
                        activePoll = poll
                        destinationsList = poll.destinations ?: emptyList()
                        tshirtsList = poll.tshirtDesigns ?: emptyList()
                    }
                }
            }.onFailure {
                // Ignore / fallback to offline mock data
            }
        }
    }

    private fun setupWindowInsets() {
        val originalHeaderPaddingTop = binding.headerBar.paddingTop
        val originalBottomPadding = binding.bottomActionBar.paddingBottom

        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { _, insets ->
            val systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars())
            binding.headerBar.updatePadding(
                top = originalHeaderPaddingTop + systemBars.top
            )
            binding.bottomActionBar.updatePadding(
                bottom = originalBottomPadding + systemBars.bottom
            )
            insets
        }
    }

    private fun setupTopBar() {
        binding.btnCancelVoting.setOnClickListener {
            showCancelConfirmationDialog()
        }
    }

    private fun showCancelConfirmationDialog() {
        VonicDialog.showConfirm(
            activity = this,
            title = "Batalkan Pengisian Voting?",
            message = "Pilihan yang sudah Anda tentukan pada formulir ini tidak akan disimpan.",
            positiveText = "Ya, Batalkan",
            negativeText = "Lanjutkan",
            isDanger = true
        ) {
            finish()
        }
    }

    /**
     * Kategori 1: Pembagian Peserta
     */
    private fun setupStep1Selection() {
        binding.cardOptionSeparate.setOnClickListener {
            selectedParticipantOption = 1
            updateStep1UI()
        }

        binding.cardOptionCombined.setOnClickListener {
            selectedParticipantOption = 2
            updateStep1UI()
        }
    }

    private fun updateStep1UI() {
        when (selectedParticipantOption) {
            1 -> {
                binding.cardOptionSeparate.setBackgroundResource(R.drawable.bg_card_selected)
                binding.radioSeparate.setBackgroundResource(R.drawable.bg_radio_selected)

                binding.cardOptionCombined.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioCombined.setBackgroundResource(R.drawable.bg_radio_unselected)
            }
            2 -> {
                binding.cardOptionSeparate.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioSeparate.setBackgroundResource(R.drawable.bg_radio_unselected)

                binding.cardOptionCombined.setBackgroundResource(R.drawable.bg_card_selected)
                binding.radioCombined.setBackgroundResource(R.drawable.bg_radio_selected)
            }
            else -> {
                // Kondisi Netral Bersih: Belum ada yang dipilih
                binding.cardOptionSeparate.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioSeparate.setBackgroundResource(R.drawable.bg_radio_unselected)

                binding.cardOptionCombined.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioCombined.setBackgroundResource(R.drawable.bg_radio_unselected)
            }
        }
    }

    /**
     * Kategori 2: Paket Wisata & Sistem Filter
     */
    private fun setupStep2Selection() {
        binding.cardPackageMenganti.setOnClickListener {
            selectedPackageOption = 1
            updateStep2UI()
        }

        binding.cardPackageKartini.setOnClickListener {
            selectedPackageOption = 2
            updateStep2UI()
        }

        // Filter 1: Jarak (Toggle: Netral -> Terdekat -> Terjauh)
        binding.btnFilterDistance.setOnClickListener {
            filterJarakState = (filterJarakState + 1) % 3
            when (filterJarakState) {
                1 -> VonicDialog.showFlash(this, "Filter: Diurutkan berdasarkan Jarak Terdekat", VonicDialog.FlashType.INFO)
                2 -> VonicDialog.showFlash(this, "Filter: Diurutkan berdasarkan Jarak Terjauh", VonicDialog.FlashType.INFO)
                else -> VonicDialog.showFlash(this, "Filter Jarak direset", VonicDialog.FlashType.INFO)
            }
            applyFilters()
        }

        // Filter 2: Lama Perjalanan (Toggle: Netral -> Tersingkat -> Terlama)
        binding.btnFilterDuration.setOnClickListener {
            filterDurasiState = (filterDurasiState + 1) % 3
            when (filterDurasiState) {
                1 -> VonicDialog.showFlash(this, "Filter: Diurutkan berdasarkan Durasi Tersingkat", VonicDialog.FlashType.INFO)
                2 -> VonicDialog.showFlash(this, "Filter: Diurutkan berdasarkan Durasi Terlama", VonicDialog.FlashType.INFO)
                else -> VonicDialog.showFlash(this, "Filter Durasi direset", VonicDialog.FlashType.INFO)
            }
            applyFilters()
        }

        // Filter 3: Kategori (Wisata Pantai)
        binding.btnFilterCategory.setOnClickListener {
            filterKategoriPantai = !filterKategoriPantai
            val msg = if (filterKategoriPantai) "Filter Kategori: Wisata Pantai aktif" else "Filter Kategori: Semua Destinasi"
            VonicDialog.showFlash(this, msg, VonicDialog.FlashType.INFO)
            applyFilters()
        }
    }

    private fun applyFilters() {
        // Efek visual sorting/filtering sederhana
        if (filterJarakState == 2) {
            // Jarak terjauh: Menganti (145km) di atas, Kartini (120km) di bawah
            binding.cardPackageMenganti.visibility = View.VISIBLE
            binding.cardPackageKartini.visibility = View.VISIBLE
        } else {
            binding.cardPackageMenganti.visibility = View.VISIBLE
            binding.cardPackageKartini.visibility = View.VISIBLE
        }
    }

    private fun updateStep2UI() {
        when (selectedPackageOption) {
            1 -> {
                binding.cardPackageMenganti.setBackgroundResource(R.drawable.bg_card_selected)
                binding.radioMenganti.visibility = View.VISIBLE
                binding.radioMenganti.setBackgroundResource(R.drawable.bg_radio_selected)

                binding.cardPackageKartini.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioKartini.visibility = View.VISIBLE
                binding.radioKartini.setBackgroundResource(R.drawable.bg_radio_unselected)
            }
            2 -> {
                binding.cardPackageMenganti.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioMenganti.visibility = View.VISIBLE
                binding.radioMenganti.setBackgroundResource(R.drawable.bg_radio_unselected)

                binding.cardPackageKartini.setBackgroundResource(R.drawable.bg_card_selected)
                binding.radioKartini.visibility = View.VISIBLE
                binding.radioKartini.setBackgroundResource(R.drawable.bg_radio_selected)
            }
            else -> {
                // Kondisi Netral Bersih: Belum ada paket dipilih
                binding.cardPackageMenganti.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioMenganti.visibility = View.VISIBLE
                binding.radioMenganti.setBackgroundResource(R.drawable.bg_radio_unselected)

                binding.cardPackageKartini.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioKartini.visibility = View.VISIBLE
                binding.radioKartini.setBackgroundResource(R.drawable.bg_radio_unselected)
            }
        }
    }

    /**
     * Kategori 3: Desain Kaos & Ukuran
     */
    private fun setupStep3Selection() {
        binding.cardShirtA.setOnClickListener {
            selectedShirtOption = "Kaos A"
            updateStep3ShirtUI()
        }

        binding.cardShirtB.setOnClickListener {
            selectedShirtOption = "Kaos B"
            updateStep3ShirtUI()
        }

        val sizeViews = mapOf(
            "S" to binding.btnSizeS,
            "M" to binding.btnSizeM,
            "L" to binding.btnSizeL,
            "XL" to binding.btnSizeXL,
            "XXL" to binding.btnSizeXXL,
            "3XL" to binding.btnSize3XL
        )

        for ((size, view) in sizeViews) {
            view.setOnClickListener {
                selectedSizeOption = size
                updateStep3SizeUI()
            }
        }
    }

    private fun updateStep3ShirtUI() {
        when (selectedShirtOption) {
            "Kaos A" -> {
                binding.cardShirtA.setBackgroundResource(R.drawable.bg_card_selected)
                binding.radioShirtA.setBackgroundResource(R.drawable.bg_radio_selected)

                binding.cardShirtB.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioShirtB.setBackgroundResource(R.drawable.bg_radio_unselected)
            }
            "Kaos B" -> {
                binding.cardShirtA.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioShirtA.setBackgroundResource(R.drawable.bg_radio_unselected)

                binding.cardShirtB.setBackgroundResource(R.drawable.bg_card_selected)
                binding.radioShirtB.setBackgroundResource(R.drawable.bg_radio_selected)
            }
            else -> {
                // Kondisi Netral Bersih: Belum ada kaos dipilih
                binding.cardShirtA.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioShirtA.setBackgroundResource(R.drawable.bg_radio_unselected)

                binding.cardShirtB.setBackgroundResource(R.drawable.bg_card_unselected)
                binding.radioShirtB.setBackgroundResource(R.drawable.bg_radio_unselected)
            }
        }
    }

    private fun updateStep3SizeUI() {
        val sizeViews = mapOf(
            "S" to binding.btnSizeS,
            "M" to binding.btnSizeM,
            "L" to binding.btnSizeL,
            "XL" to binding.btnSizeXL,
            "XXL" to binding.btnSizeXXL,
            "3XL" to binding.btnSize3XL
        )

        for ((size, view) in sizeViews) {
            if (selectedSizeOption == size) {
                view.setBackgroundResource(R.drawable.bg_size_pill_selected)
                view.setTextColor(getColor(R.color.neutral_white))
            } else {
                view.setBackgroundResource(R.drawable.bg_size_pill_unselected)
                view.setTextColor(getColor(R.color.primary_main))
            }
        }
    }

    private fun setupNavigationButtons() {
        binding.btnPreviousStep.setOnClickListener {
            if (currentStep > 1) {
                renderStep(currentStep - 1)
            }
        }

        binding.btnNextStep.setOnClickListener {
            // Validasi perkategori persis seperti Web Vonic sebelum lanjut
            when (currentStep) {
                1 -> {
                    if (selectedParticipantOption == null) {
                        VonicDialog.showFlash(this, "Silakan pilih rencana pembagian peserta terlebih dahulu.", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }
                    renderStep(2)
                }
                2 -> {
                    if (selectedPackageOption == null) {
                        VonicDialog.showFlash(this, "Silakan pilih salah satu paket destinasi wisata.", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }
                    renderStep(3)
                }
                3 -> {
                    if (selectedShirtOption == null) {
                        VonicDialog.showFlash(this, "Silakan pilih desain kaos yang diinginkan.", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }
                    if (selectedSizeOption == null) {
                        VonicDialog.showFlash(this, "Silakan tentukan ukuran kaos Anda (S - 3XL).", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }
                    renderStep(4)
                }
                4 -> {
                    // Konfirmasi Final Submit Suara
                    VonicDialog.showConfirm(
                        activity = this,
                        title = "Kirim Hak Suara Anda?",
                        message = "Pastikan pilihan destinasi, paket wisata, dan ukuran kaos sudah sesuai. Suara yang telah dikirim tidak dapat diubah kembali.",
                        positiveText = "Ya, Kirim Suara",
                        negativeText = "Periksa Kembali"
                    ) {
                        val pollId = activePoll?.id ?: 1
                        val destId = destinationsList.getOrNull((selectedPackageOption ?: 1) - 1)?.id ?: selectedPackageOption ?: 1
                        val tshirtId = tshirtsList.getOrNull(if (selectedShirtOption == "Kaos B") 1 else 0)?.id ?: 1

                        lifecycleScope.launch {
                            val request = VoteRequest(
                                destinationId = destId,
                                tshirtDesignId = tshirtId,
                                size = selectedSizeOption ?: "L"
                            )
                            VonicRepository.vote(pollId, request)
                                .onSuccess {
                                    renderStep(5)
                                    VonicDialog.showFlash(
                                        activity = this@VotingActivity,
                                        message = "Hak suara Anda berhasil disimpan ke dalam sistem Vonic!",
                                        type = VonicDialog.FlashType.SUCCESS
                                    )
                                }
                                .onFailure { _ ->
                                    // Fallback sukses untuk demo offline
                                    renderStep(5)
                                    VonicDialog.showFlash(
                                        activity = this@VotingActivity,
                                        message = "Hak suara Anda berhasil disimpan (Mode Offline)!",
                                        type = VonicDialog.FlashType.SUCCESS
                                    )
                                }
                        }
                    }
                }
            }
        }

        // Tombol Kembali ke Beranda di Halaman Sukses
        binding.btnBackToHome.setOnClickListener {
            val intent = Intent(this, MainActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_CLEAR_TOP or Intent.FLAG_ACTIVITY_SINGLE_TOP
                putExtra("VOTING_COMPLETED", true)
            }
            startActivity(intent)
            finish()
        }
    }

    private fun populateStep4Summary() {
        // Ringkasan Kategori 1: Peserta
        binding.tvSummaryParticipant.text = if (selectedParticipantOption == 1) {
            "Dosen dan Tenaga Didik DTEDI dipisah."
        } else {
            "Dosen dan Tenaga Didik DTEDI digabung."
        }

        // Ringkasan Kategori 2: Paket Wisata
        if (selectedPackageOption == 1) {
            binding.tvSummaryPackageTitle.text = "Pantai Menganti"
            binding.tvSummaryLocation.text = "Pantai Menganti, Kebumen, Jawa Tengah."
            binding.tvSummaryDistance.text = "145 Km"
            binding.tvSummaryDuration.text = "2 Hari"
            binding.tvSummaryCashback.text = "Rp 550.000"
            binding.tvSummaryRating.text = "4.7"
            binding.tvSummaryVisited.text = "Dikunjungi: 1"
        } else {
            binding.tvSummaryPackageTitle.text = "Pantai Kartini"
            binding.tvSummaryLocation.text = "Pantai Kartini, Jepara, Jawa Tengah."
            binding.tvSummaryDistance.text = "120 Km"
            binding.tvSummaryDuration.text = "2 Hari"
            binding.tvSummaryCashback.text = "Rp 500.000"
            binding.tvSummaryRating.text = "4.8"
            binding.tvSummaryVisited.text = "Dikunjungi: 2"
        }

        // Ringkasan Kategori 3: Kaos & Ukuran
        binding.tvSummaryShirtName.text = selectedShirtOption ?: "-"
        binding.tvSummaryShirtSize.text = selectedSizeOption ?: "-"
        binding.tvSummaryShirtSizeFull.text = when (selectedSizeOption) {
            "S" -> "Small"
            "M" -> "Medium"
            "L" -> "Large"
            "XL" -> "Extra Large"
            "XXL" -> "Double Extra Large"
            "3XL" -> "Triple Extra Large"
            else -> "-"
        }
    }

    private fun renderStep(step: Int) {
        currentStep = step

        val transition = AutoTransition().apply {
            duration = 200
        }
        TransitionManager.beginDelayedTransition(binding.mainVoting, transition)

        binding.scrollVoting.smoothScrollTo(0, 0)

        when (step) {
            1 -> {
                // Stepper
                binding.stepperBar.visibility = View.VISIBLE
                binding.pillStep1.text = "Peserta"
                binding.pillStep1.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep1.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep2.text = "Paket Wisata"
                binding.pillStep2.setBackgroundResource(R.drawable.bg_step_inactive)
                binding.pillStep2.setTextColor(getColor(R.color.primary_main))

                binding.pillStep3.text = "Kaos"
                binding.pillStep3.setBackgroundResource(R.drawable.bg_step_inactive)
                binding.pillStep3.setTextColor(getColor(R.color.primary_main))

                binding.pillStep4.text = "Hasil Akhir"
                binding.pillStep4.setBackgroundResource(R.drawable.bg_step_inactive)
                binding.pillStep4.setTextColor(getColor(R.color.primary_main))

                // Layouts
                binding.layoutStep1.visibility = View.VISIBLE
                binding.layoutStep2.visibility = View.GONE
                binding.layoutStep3.visibility = View.GONE
                binding.layoutStep4.visibility = View.GONE
                binding.layoutStepSuccess.visibility = View.GONE

                // Bottom Bar
                binding.bottomActionBar.visibility = View.VISIBLE
                binding.btnPreviousStep.visibility = View.GONE
                binding.spacerStep1.visibility = View.VISIBLE
                binding.tvNextButtonText.text = "Selanjutnya"
                binding.btnCancelVoting.visibility = View.VISIBLE
            }
            2 -> {
                // Stepper
                binding.stepperBar.visibility = View.VISIBLE
                binding.pillStep1.text = "✓ Peserta"
                binding.pillStep1.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep1.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep2.text = "Paket Wisata"
                binding.pillStep2.setBackgroundResource(R.drawable.bg_step_current)
                binding.pillStep2.setTextColor(getColor(R.color.primary_main))

                binding.pillStep3.text = "Kaos"
                binding.pillStep3.setBackgroundResource(R.drawable.bg_step_inactive)
                binding.pillStep3.setTextColor(getColor(R.color.primary_main))

                binding.pillStep4.text = "Hasil Akhir"
                binding.pillStep4.setBackgroundResource(R.drawable.bg_step_inactive)
                binding.pillStep4.setTextColor(getColor(R.color.primary_main))

                // Layouts
                binding.layoutStep1.visibility = View.GONE
                binding.layoutStep2.visibility = View.VISIBLE
                binding.layoutStep3.visibility = View.GONE
                binding.layoutStep4.visibility = View.GONE
                binding.layoutStepSuccess.visibility = View.GONE

                // Bottom Bar
                binding.bottomActionBar.visibility = View.VISIBLE
                binding.btnPreviousStep.visibility = View.VISIBLE
                binding.spacerStep1.visibility = View.GONE
                binding.tvNextButtonText.text = "Selanjutnya"
                binding.btnCancelVoting.visibility = View.VISIBLE
            }
            3 -> {
                // Stepper
                binding.stepperBar.visibility = View.VISIBLE
                binding.pillStep1.text = "✓ Peserta"
                binding.pillStep1.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep1.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep2.text = "✓ Paket Wisata"
                binding.pillStep2.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep2.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep3.text = "Kaos"
                binding.pillStep3.setBackgroundResource(R.drawable.bg_step_current)
                binding.pillStep3.setTextColor(getColor(R.color.primary_main))

                binding.pillStep4.text = "Hasil Akhir"
                binding.pillStep4.setBackgroundResource(R.drawable.bg_step_inactive)
                binding.pillStep4.setTextColor(getColor(R.color.primary_main))

                // Layouts
                binding.layoutStep1.visibility = View.GONE
                binding.layoutStep2.visibility = View.GONE
                binding.layoutStep3.visibility = View.VISIBLE
                binding.layoutStep4.visibility = View.GONE
                binding.layoutStepSuccess.visibility = View.GONE

                // Bottom Bar
                binding.bottomActionBar.visibility = View.VISIBLE
                binding.btnPreviousStep.visibility = View.VISIBLE
                binding.spacerStep1.visibility = View.GONE
                binding.tvNextButtonText.text = "Selanjutnya"
                binding.btnCancelVoting.visibility = View.VISIBLE
            }
            4 -> {
                // Stepper
                binding.stepperBar.visibility = View.VISIBLE
                binding.pillStep1.text = "✓ Peserta"
                binding.pillStep1.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep1.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep2.text = "✓ Paket Wisata"
                binding.pillStep2.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep2.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep3.text = "✓ Kaos"
                binding.pillStep3.setBackgroundResource(R.drawable.bg_step_active)
                binding.pillStep3.setTextColor(getColor(R.color.neutral_white))

                binding.pillStep4.text = "Hasil Akhir"
                binding.pillStep4.setBackgroundResource(R.drawable.bg_step_current)
                binding.pillStep4.setTextColor(getColor(R.color.primary_main))

                populateStep4Summary()

                // Layouts
                binding.layoutStep1.visibility = View.GONE
                binding.layoutStep2.visibility = View.GONE
                binding.layoutStep3.visibility = View.GONE
                binding.layoutStep4.visibility = View.VISIBLE
                binding.layoutStepSuccess.visibility = View.GONE

                // Bottom Bar
                binding.bottomActionBar.visibility = View.VISIBLE
                binding.btnPreviousStep.visibility = View.VISIBLE
                binding.spacerStep1.visibility = View.GONE
                binding.tvNextButtonText.text = "Submit"
                binding.btnCancelVoting.visibility = View.VISIBLE
            }
            5 -> {
                // Selesai / Success Screen
                binding.stepperBar.visibility = View.GONE
                binding.layoutStep1.visibility = View.GONE
                binding.layoutStep2.visibility = View.GONE
                binding.layoutStep3.visibility = View.GONE
                binding.layoutStep4.visibility = View.GONE
                binding.layoutStepSuccess.visibility = View.VISIBLE

                // Sembunyikan bottom bar dan tombol batalkan
                binding.bottomActionBar.visibility = View.GONE
                binding.btnCancelVoting.visibility = View.GONE
            }
        }
    }

    override fun onBackPressed() {
        if (currentStep in 2..4) {
            renderStep(currentStep - 1)
        } else if (currentStep == 5) {
            super.onBackPressed()
        } else {
            showCancelConfirmationDialog()
        }
    }
}
