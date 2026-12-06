package com.example.vonic

import android.content.Intent
import android.os.Bundle
import android.view.View
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.lifecycle.lifecycleScope
import androidx.transition.AutoTransition
import androidx.transition.TransitionManager
import com.example.vonic.databinding.ActivityVotingBinding
import kotlinx.coroutines.launch
import org.json.JSONObject
import retrofit2.HttpException
import java.text.NumberFormat
import java.util.Locale

class VotingActivity : AppCompatActivity() {

    private lateinit var binding: ActivityVotingBinding
    private var currentStep = 1

    private var activePoll: Poll? = null
    private var participantOptions: List<PesertaOption> = emptyList()
    private var destinationsList: List<Destinasi> = emptyList()
    private var displayedDestinations: List<Destinasi> = emptyList()
    private var tshirtsList: List<DesainKaos> = emptyList()
    private var alreadyVoted = false

    // State Pilihan User - KONDISI NETRAL (Default null, persis seperti Web Vonic)
    private var selectedParticipantOption: Int? = null // 1: Opsi 1, 2: Opsi 2
    private var selectedDestination: Destinasi? = null
    private var selectedShirt: DesainKaos? = null
    private var selectedSizeOption: String? = null // S, M, L, XL, XXL, 3XL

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

    override fun onPause() {
        super.onPause()
        val poll = activePoll ?: return
        if (!alreadyVoted && currentStep in 1..4) {
            saveDraft(poll.id)
        }
    }

    private fun draftKey(pollId: Int, field: String): String = "draft_${pollId}_$field"

    private fun saveDraft(pollId: Int) {
        val prefs = getSharedPreferences("vonic_voting_draft", MODE_PRIVATE)
        prefs.edit().apply {
            selectedParticipantOption?.let { putInt(draftKey(pollId, "participant"), it) }
                ?: remove(draftKey(pollId, "participant"))
            selectedDestination?.id?.let { putInt(draftKey(pollId, "dest_id"), it) }
                ?: remove(draftKey(pollId, "dest_id"))
            selectedShirt?.id?.let { putInt(draftKey(pollId, "shirt_id"), it) }
                ?: remove(draftKey(pollId, "shirt_id"))
            selectedSizeOption?.let { putString(draftKey(pollId, "size"), it) }
                ?: remove(draftKey(pollId, "size"))
            putInt(draftKey(pollId, "step"), currentStep)
        }.apply()
    }

    private fun restoreDraft(pollId: Int) {
        val prefs = getSharedPreferences("vonic_voting_draft", MODE_PRIVATE)
        if (!prefs.contains(draftKey(pollId, "step"))) return

        if (prefs.contains(draftKey(pollId, "participant"))) {
            selectedParticipantOption = prefs.getInt(draftKey(pollId, "participant"), 0).takeIf { it > 0 }
        }
        if (prefs.contains(draftKey(pollId, "dest_id"))) {
            val destId = prefs.getInt(draftKey(pollId, "dest_id"), -1)
            selectedDestination = destinationsList.firstOrNull { it.id == destId }
        }
        if (prefs.contains(draftKey(pollId, "shirt_id"))) {
            val shirtId = prefs.getInt(draftKey(pollId, "shirt_id"), -1)
            selectedShirt = tshirtsList.firstOrNull { it.id == shirtId }
        }
        selectedSizeOption = prefs.getString(draftKey(pollId, "size"), null)

        val savedStep = prefs.getInt(draftKey(pollId, "step"), 1).coerceIn(1, 4)
        updateStep1UI()
        updateStep2UI()
        updateStep3ShirtUI()
        updateStep3SizeUI()
        renderStep(savedStep)
    }

    private fun clearDraft(pollId: Int) {
        val prefs = getSharedPreferences("vonic_voting_draft", MODE_PRIVATE)
        prefs.edit()
            .remove(draftKey(pollId, "participant"))
            .remove(draftKey(pollId, "dest_id"))
            .remove(draftKey(pollId, "shirt_id"))
            .remove(draftKey(pollId, "size"))
            .remove(draftKey(pollId, "step"))
            .apply()
    }

    private fun loadPollData() {
        lifecycleScope.launch {
            VonicRepository.polls().onSuccess { polls ->
                val active = polls.firstOrNull {
                    it.status.equals("aktif", true) || it.status.equals("active", true)
                } ?: polls.firstOrNull()

                if (active != null) {
                    VonicRepository.pollPilihan(active.id).onSuccess { pilihan ->
                        applyPollData(pilihan.periode, pilihan.sudahMemilih)
                    }.onFailure {
                        applyPollData(active, false)
                    }
                }
            }.onFailure {
                VonicDialog.showFlash(
                    this@VotingActivity,
                    "Gagal memuat data polling dari server.",
                    VonicDialog.FlashType.WARNING
                )
            }
        }
    }

    private fun applyPollData(poll: Poll, sudahMemilih: Boolean) {
        activePoll = poll
        alreadyVoted = sudahMemilih
        participantOptions = poll.config?.peserta?.options.orEmpty()
        destinationsList = poll.destinations.orEmpty()
        tshirtsList = poll.tshirtDesigns.orEmpty()

        // Step 1: Opsi peserta dari config backend
        participantOptions.getOrNull(0)?.let { binding.tvOptionSeparate.text = it.label }
        participantOptions.getOrNull(1)?.let { binding.tvOptionCombined.text = it.label }
        if (participantOptions.size < 2) {
            binding.cardOptionCombined.visibility = View.GONE
        } else {
            binding.cardOptionCombined.visibility = View.VISIBLE
        }

        // Step 2: Paket wisata + filter
        applyFilters()

        // Step 3: Desain kaos
        bindShirtCards()

        if (!sudahMemilih) {
            restoreDraft(poll.id)
        }

        if (sudahMemilih) {
            VonicDialog.showFlash(
                this,
                "Anda sudah memberikan suara pada periode ${poll.title}.",
                VonicDialog.FlashType.INFO
            )
        }
    }

    private fun bindDestinationCards() {
        val first = displayedDestinations.getOrNull(0)
        val second = displayedDestinations.getOrNull(1)

        if (first != null) {
            binding.cardPackageMenganti.visibility = View.VISIBLE
            binding.tvPackage1Title.text = first.name
            binding.tvPackage1Rating.text = first.rating?.toString() ?: "-"
            binding.tvPackage1Visited.text = "Dikunjungi: ${first.totalKunjungan ?: 0}"
            binding.tvPackage1Location.text = first.lokasi ?: first.provinsi ?: "-"
            binding.tvPackage1Distance.text = first.jarak ?: "-"
            binding.tvPackage1Duration.text = first.durasiPerjalanan ?: "-"
            binding.tvPackage1Benefit.text = first.benefit?.replace(", ", "\n") ?: "-"
            binding.tvPackage1Cashback.text = formatRupiah(first.harga)
        } else {
            binding.cardPackageMenganti.visibility = View.GONE
        }

        if (second != null) {
            binding.cardPackageKartini.visibility = View.VISIBLE
            binding.tvPackage2Title.text = second.name
            binding.tvPackage2Rating.text = second.rating?.toString() ?: "-"
            binding.tvPackage2Visited.text = "Dikunjungi: ${second.totalKunjungan ?: 0}"
            binding.tvPackage2Location.text = second.lokasi ?: second.provinsi ?: "-"
            binding.tvPackage2Distance.text = second.jarak ?: "-"
            binding.tvPackage2Duration.text = second.durasiPerjalanan ?: "-"
            binding.tvPackage2Benefit.text = second.benefit?.replace(", ", "\n") ?: "-"
            binding.tvPackage2Cashback.text = formatRupiah(second.harga)
        } else {
            binding.cardPackageKartini.visibility = View.GONE
        }

        updateStep2UI()
    }

    private fun bindShirtCards() {
        val first = tshirtsList.getOrNull(0)
        val second = tshirtsList.getOrNull(1)

        if (first != null) {
            binding.cardShirtA.visibility = View.VISIBLE
            binding.tvShirtATitle.text = first.name
            binding.tvShirtASubtitle.text = first.name
        }

        if (second != null) {
            binding.cardShirtB.visibility = View.VISIBLE
            binding.tvShirtBTitle.text = second.name
            binding.tvShirtBSubtitle.text = second.name
        } else if (tshirtsList.isNotEmpty()) {
            binding.cardShirtB.visibility = View.GONE
        }

        updateStep3ShirtUI()
    }

    private fun formatRupiah(amount: Long?): String {
        if (amount == null) return "-"
        val formatter = NumberFormat.getInstance(Locale("in", "ID"))
        return "Rp ${formatter.format(amount)}"
    }

    private fun extractLeadingNumber(text: String?): Double {
        if (text.isNullOrBlank()) return Double.MAX_VALUE
        val match = Regex("""\d+(\.\d+)?""").find(text.replace(",", "."))
        return match?.value?.toDoubleOrNull() ?: Double.MAX_VALUE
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
            selectedDestination = displayedDestinations.getOrNull(0)
            updateStep2UI()
        }

        binding.cardPackageKartini.setOnClickListener {
            selectedDestination = displayedDestinations.getOrNull(1)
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
        var result = destinationsList
        if (filterKategoriPantai) {
            result = result.filter { it.kategori?.contains("Pantai", ignoreCase = true) == true }
        }
        result = when (filterJarakState) {
            1 -> result.sortedBy { extractLeadingNumber(it.jarak) }
            2 -> result.sortedByDescending { extractLeadingNumber(it.jarak) }
            else -> result
        }
        result = when (filterDurasiState) {
            1 -> result.sortedBy { extractLeadingNumber(it.durasiPerjalanan) }
            2 -> result.sortedByDescending { extractLeadingNumber(it.durasiPerjalanan) }
            else -> result
        }

        displayedDestinations = result
        if (selectedDestination != null && displayedDestinations.none { it.id == selectedDestination?.id }) {
            selectedDestination = null
        }
        bindDestinationCards()
    }

    private fun updateStep2UI() {
        val firstId = displayedDestinations.getOrNull(0)?.id
        val secondId = displayedDestinations.getOrNull(1)?.id
        val selectedId = selectedDestination?.id

        val firstSelected = selectedId != null && selectedId == firstId
        val secondSelected = selectedId != null && selectedId == secondId

        binding.cardPackageMenganti.setBackgroundResource(
            if (firstSelected) R.drawable.bg_card_selected else R.drawable.bg_card_unselected
        )
        binding.radioMenganti.visibility = View.VISIBLE
        binding.radioMenganti.setBackgroundResource(
            if (firstSelected) R.drawable.bg_radio_selected else R.drawable.bg_radio_unselected
        )

        binding.cardPackageKartini.setBackgroundResource(
            if (secondSelected) R.drawable.bg_card_selected else R.drawable.bg_card_unselected
        )
        binding.radioKartini.visibility = View.VISIBLE
        binding.radioKartini.setBackgroundResource(
            if (secondSelected) R.drawable.bg_radio_selected else R.drawable.bg_radio_unselected
        )
    }

    /**
     * Kategori 3: Desain Kaos & Ukuran
     */
    private fun setupStep3Selection() {
        binding.cardShirtA.setOnClickListener {
            selectedShirt = tshirtsList.getOrNull(0)
            updateStep3ShirtUI()
        }

        binding.cardShirtB.setOnClickListener {
            selectedShirt = tshirtsList.getOrNull(1)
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
        val firstId = tshirtsList.getOrNull(0)?.id
        val secondId = tshirtsList.getOrNull(1)?.id
        val selectedId = selectedShirt?.id

        val firstSelected = selectedId != null && selectedId == firstId
        val secondSelected = selectedId != null && selectedId == secondId

        binding.cardShirtA.setBackgroundResource(
            if (firstSelected) R.drawable.bg_card_selected else R.drawable.bg_card_unselected
        )
        binding.radioShirtA.setBackgroundResource(
            if (firstSelected) R.drawable.bg_radio_selected else R.drawable.bg_radio_unselected
        )

        binding.cardShirtB.setBackgroundResource(
            if (secondSelected) R.drawable.bg_card_selected else R.drawable.bg_card_unselected
        )
        binding.radioShirtB.setBackgroundResource(
            if (secondSelected) R.drawable.bg_radio_selected else R.drawable.bg_radio_unselected
        )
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

    private fun selectedParticipantLabel(): String {
        val idx = (selectedParticipantOption ?: 1) - 1
        return participantOptions.getOrNull(idx)?.label
            ?: if (selectedParticipantOption == 1) {
                "Dosen dan Tenaga Didik dipisah"
            } else {
                "Dosen dan Tenaga Didik digabung"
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
                    if (selectedDestination == null) {
                        VonicDialog.showFlash(this, "Silakan pilih salah satu paket destinasi wisata.", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }
                    renderStep(3)
                }
                3 -> {
                    if (selectedShirt == null) {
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
                    if (alreadyVoted) {
                        VonicDialog.showFlash(this, "Anda sudah melakukan voting pada periode ini.", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }

                    val poll = activePoll
                    val dest = selectedDestination
                    val shirt = selectedShirt
                    if (poll == null || dest == null || shirt == null) {
                        VonicDialog.showFlash(this, "Data polling belum lengkap. Coba muat ulang.", VonicDialog.FlashType.WARNING)
                        return@setOnClickListener
                    }

                    // Konfirmasi Final Submit Suara
                    VonicDialog.showConfirm(
                        activity = this,
                        title = "Kirim Hak Suara Anda?",
                        message = "Pastikan pilihan destinasi, paket wisata, dan ukuran kaos sudah sesuai. Suara yang telah dikirim tidak dapat diubah kembali.",
                        positiveText = "Ya, Kirim Suara",
                        negativeText = "Periksa Kembali"
                    ) {
                        lifecycleScope.launch {
                            val request = VoteRequest(
                                idPaket = dest.id,
                                idKaos = shirt.id,
                                pilihanKelompok = selectedParticipantLabel(),
                                ukuran = listOf(
                                    VoteSizeItem(
                                        kodeUkuran = selectedSizeOption ?: "L",
                                        jumlah = 1
                                    )
                                )
                            )
                            VonicRepository.vote(poll.id, request)
                                .onSuccess {
                                    clearDraft(poll.id)
                                    renderStep(5)
                                    VonicDialog.showFlash(
                                        activity = this@VotingActivity,
                                        message = "Hak suara Anda berhasil disimpan ke dalam sistem Vonic!",
                                        type = VonicDialog.FlashType.SUCCESS
                                    )
                                }
                                .onFailure { e ->
                                    val msg = extractErrorMessage(e)
                                    VonicDialog.showFlash(
                                        activity = this@VotingActivity,
                                        message = msg,
                                        type = VonicDialog.FlashType.ERROR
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

    private fun extractErrorMessage(e: Throwable): String {
        if (e is HttpException) {
            val raw = e.response()?.errorBody()?.string()
            val parsed = try {
                JSONObject(raw ?: "").optString("message", "")
            } catch (_: Exception) {
                ""
            }
            if (parsed.isNotBlank()) return parsed
            if (e.code() == 401) return "Sesi login tidak valid. Silakan login ulang."
            return "Gagal mengirim suara (HTTP ${e.code()})."
        }
        return "Gagal terhubung ke server: ${e.localizedMessage ?: "Periksa koneksi Anda"}"
    }

    private fun populateStep4Summary() {
        // Ringkasan Kategori 1: Peserta
        binding.tvSummaryParticipant.text = selectedParticipantLabel()

        // Ringkasan Kategori 2: Paket Wisata
        val dest = selectedDestination
        if (dest != null) {
            binding.tvSummaryPackageTitle.text = dest.name
            binding.tvSummaryLocation.text = dest.lokasi ?: dest.provinsi ?: "-"
            binding.tvSummaryDistance.text = dest.jarak ?: "-"
            binding.tvSummaryDuration.text = dest.durasiPerjalanan ?: "-"
            binding.tvSummaryCashback.text = formatRupiah(dest.harga)
            binding.tvSummaryRating.text = dest.rating?.toString() ?: "-"
            binding.tvSummaryVisited.text = "Dikunjungi: ${dest.totalKunjungan ?: 0}"
        }

        // Ringkasan Kategori 3: Kaos & Ukuran
        binding.tvSummaryShirtName.text = selectedShirt?.name ?: "-"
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
