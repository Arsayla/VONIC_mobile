package com.example.vonic

import android.app.Activity
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.view.Gravity
import android.view.LayoutInflater
import android.view.View
import android.view.ViewGroup
import android.widget.FrameLayout
import androidx.appcompat.app.AlertDialog
import androidx.core.content.ContextCompat
import com.example.vonic.databinding.DialogLoginEmailBinding
import com.example.vonic.databinding.DialogVonicConfirmBinding
import com.example.vonic.databinding.DialogVonicEditProfileBinding
import com.example.vonic.databinding.DialogVonicNotificationsBinding
import com.example.vonic.databinding.DialogVonicResultBinding
import com.example.vonic.databinding.ViewVonicFlashBinding

object VonicDialog {

    enum class FlashType {
        SUCCESS, ERROR, WARNING, INFO
    }

    /**
     * Menampilkan Modal Konfirmasi Elegan dengan Model Tombol Vonic (Batal Outline + Action Gradient)
     */
    fun showConfirm(
        activity: Activity,
        title: String,
        message: String,
        positiveText: String = "Ya, Lanjutkan",
        negativeText: String = "Batal",
        isDanger: Boolean = false,
        onPositive: () -> Unit
    ) {
        val binding = DialogVonicConfirmBinding.inflate(LayoutInflater.from(activity))
        val dialog = AlertDialog.Builder(activity)
            .setView(binding.root)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        binding.tvConfirmTitle.text = title
        binding.tvConfirmMessage.text = message
        binding.tvConfirmActionText.text = positiveText
        binding.tvConfirmCancelText.text = negativeText

        if (isDanger) {
            binding.ivConfirmIcon.setImageResource(R.drawable.ic_close)
            binding.ivConfirmIcon.setColorFilter(ContextCompat.getColor(activity, R.color.accent_danger))
            binding.btnConfirmAction.setBackgroundResource(R.drawable.bg_button_danger_12dp)
            binding.tvConfirmActionText.setTextColor(ContextCompat.getColor(activity, R.color.neutral_white))
        } else {
            binding.btnConfirmAction.setBackgroundResource(R.drawable.bg_button_primary)
            binding.tvConfirmActionText.setTextColor(ContextCompat.getColor(activity, R.color.neutral_white))
        }

        binding.btnCloseConfirm.setOnClickListener { dialog.dismiss() }
        binding.btnConfirmCancel.setOnClickListener { dialog.dismiss() }

        binding.btnConfirmAction.setOnClickListener {
            dialog.dismiss()
            onPositive()
        }

        dialog.show()
    }

    /**
     * Menampilkan Modal Pop-up Quick-View Hasil Voting Terpilih (Sesuai Web Vonic)
     */
    fun showVoteResult(
        activity: Activity,
        eventTitle: String,
        destination: String,
        details: String,
        shirtChoice: String,
        participants: String = "200 Sivitas",
        rating: String = "4.8"
    ) {
        val binding = DialogVonicResultBinding.inflate(LayoutInflater.from(activity))
        val dialog = AlertDialog.Builder(activity)
            .setView(binding.root)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        binding.tvResultEventTitle.text = eventTitle
        binding.tvWinnerDestination.text = destination
        binding.tvWinnerDetails.text = details
        binding.tvWinnerShirt.text = shirtChoice
        binding.tvResultParticipants.text = participants

        binding.btnCloseResult.setOnClickListener { dialog.dismiss() }
        binding.btnDoneResult.setOnClickListener { dialog.dismiss() }

        dialog.show()
    }

    /**
     * Pop-up Login Email UGM (konsisten 12dp & putih)
     */
    fun showEmailLogin(
        activity: Activity,
        onSubmit: (String) -> Unit
    ) {
        val binding = DialogLoginEmailBinding.inflate(LayoutInflater.from(activity))
        val dialog = AlertDialog.Builder(activity)
            .setView(binding.root)
            .create()
        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        binding.btnCloseLoginDialog.setOnClickListener { dialog.dismiss() }
        binding.btnDialogCancel.setOnClickListener { dialog.dismiss() }
        binding.btnDialogSubmit.setOnClickListener {
            val email = binding.etLoginEmail.text?.toString()?.trim().orEmpty()
            if (email.isBlank()) {
                showFlash(activity, "Email UGM wajib diisi.", FlashType.WARNING)
                return@setOnClickListener
            }
            dialog.dismiss()
            onSubmit(email)
        }
        dialog.show()
    }

    /**
     * Pop-up Notifikasi (konsisten 12dp & putih)
     */
    fun showNotifications(
        activity: Activity,
        title: String,
        message: String,
        showMarkRead: Boolean = false,
        onMarkRead: (() -> Unit)? = null
    ) {
        val binding = DialogVonicNotificationsBinding.inflate(LayoutInflater.from(activity))
        val dialog = AlertDialog.Builder(activity)
            .setView(binding.root)
            .create()
        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        binding.tvNotifTitle.text = title
        binding.tvNotifMessage.text = message
        binding.btnNotifMarkRead.visibility = if (showMarkRead) View.VISIBLE else View.GONE

        binding.btnCloseNotif.setOnClickListener { dialog.dismiss() }
        binding.btnNotifClose.setOnClickListener { dialog.dismiss() }
        binding.btnNotifMarkRead.setOnClickListener {
            dialog.dismiss()
            onMarkRead?.invoke()
        }
        dialog.show()
    }

    /**
     * Pop-up Edit Profil (konsisten 12dp & putih)
     */
    fun showEditProfile(
        activity: Activity,
        user: User?,
        onSave: (nama: String, noTelp: String?, pekerjaan: String?, unitKerja: String?) -> Unit
    ) {
        val binding = DialogVonicEditProfileBinding.inflate(LayoutInflater.from(activity))
        val dialog = AlertDialog.Builder(activity)
            .setView(binding.root)
            .create()
        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        binding.etEditName.setText(user?.name ?: "")
        binding.etEditPhone.setText(user?.noTelp ?: "")
        binding.etEditJob.setText(user?.pekerjaan ?: "")
        binding.etEditUnit.setText(user?.unitKerja ?: "")

        binding.btnCloseEditProfile.setOnClickListener { dialog.dismiss() }
        binding.btnEditCancel.setOnClickListener { dialog.dismiss() }
        binding.btnEditSave.setOnClickListener {
            val nama = binding.etEditName.text?.toString()?.trim().orEmpty()
            if (nama.isBlank()) {
                showFlash(activity, "Nama lengkap tidak boleh kosong.", FlashType.WARNING)
                return@setOnClickListener
            }
            dialog.dismiss()
            onSave(
                nama,
                binding.etEditPhone.text?.toString()?.trim(),
                binding.etEditJob.text?.toString()?.trim(),
                binding.etEditUnit.text?.toString()?.trim()
            )
        }
        dialog.show()
    }

    /**
     * Menampilkan Flash Message Melayang Atas (Sesuai flash-message.blade.php Vonic)
     */
    fun showFlash(
        activity: Activity,
        message: String,
        type: FlashType = FlashType.SUCCESS
    ) {
        val root = activity.findViewById<ViewGroup>(android.R.id.content) ?: return
        val flashBinding = ViewVonicFlashBinding.inflate(LayoutInflater.from(activity), root, false)

        when (type) {
            FlashType.SUCCESS -> {
                flashBinding.tvFlashTitle.text = "Berhasil"
                flashBinding.tvFlashTitle.setTextColor(ContextCompat.getColor(activity, R.color.accent_success))
                flashBinding.ivFlashIcon.setImageResource(R.drawable.ic_check_circle_green)
                flashBinding.ivFlashIcon.setColorFilter(ContextCompat.getColor(activity, R.color.accent_success))
            }
            FlashType.ERROR -> {
                flashBinding.tvFlashTitle.text = "Terjadi Kesalahan"
                flashBinding.tvFlashTitle.setTextColor(ContextCompat.getColor(activity, R.color.accent_danger))
                flashBinding.ivFlashIcon.setImageResource(R.drawable.ic_close)
                flashBinding.ivFlashIcon.setColorFilter(ContextCompat.getColor(activity, R.color.accent_danger))
            }
            FlashType.WARNING -> {
                flashBinding.tvFlashTitle.text = "Perhatian"
                flashBinding.tvFlashTitle.setTextColor(ContextCompat.getColor(activity, R.color.secondary_1))
                flashBinding.ivFlashIcon.setImageResource(R.drawable.ic_info_circle)
                flashBinding.ivFlashIcon.setColorFilter(ContextCompat.getColor(activity, R.color.secondary_1))
            }
            FlashType.INFO -> {
                flashBinding.tvFlashTitle.text = "Informasi"
                flashBinding.tvFlashTitle.setTextColor(ContextCompat.getColor(activity, R.color.primary_1))
                flashBinding.ivFlashIcon.setImageResource(R.drawable.ic_info_circle)
                flashBinding.ivFlashIcon.setColorFilter(ContextCompat.getColor(activity, R.color.primary_1))
            }
        }

        flashBinding.tvFlashMessage.text = message

        val params = FrameLayout.LayoutParams(
            ViewGroup.LayoutParams.MATCH_PARENT,
            ViewGroup.LayoutParams.WRAP_CONTENT
        ).apply {
            gravity = Gravity.TOP
            topMargin = 40
        }

        root.addView(flashBinding.root, params)

        flashBinding.root.alpha = 0f
        flashBinding.root.translationY = -40f
        flashBinding.root.animate()
            .alpha(1f)
            .translationY(0f)
            .setDuration(250)
            .start()

        val dismissAction = {
            flashBinding.root.animate()
                .alpha(0f)
                .translationY(-40f)
                .setDuration(200)
                .withEndAction { root.removeView(flashBinding.root) }
                .start()
        }

        flashBinding.btnDismissFlash.setOnClickListener { dismissAction() }

        // Otomatis hilang dalam 4 detik
        flashBinding.root.postDelayed({
            if (flashBinding.root.parent != null) {
                dismissAction()
            }
        }, 4000)
    }
}
