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
import com.example.vonic.databinding.DialogVonicConfirmBinding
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
            binding.btnConfirmAction.setBackgroundResource(R.drawable.bg_pill_danger)
            binding.tvConfirmActionText.setTextColor(ContextCompat.getColor(activity, R.color.accent_danger))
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
