package com.example.vonic

import android.content.Context

object TokenStore {
    private const val PREF = "vonic_prefs"
    private const val KEY = "token"

    fun save(ctx: Context, token: String) {
        ctx.getSharedPreferences(PREF, Context.MODE_PRIVATE).edit().putString(KEY, token).apply()
        ApiClient.token = token
    }

    fun load(ctx: Context): String? {
        val t = ctx.getSharedPreferences(PREF, Context.MODE_PRIVATE).getString(KEY, null)
        ApiClient.token = t
        return t
    }

    fun clear(ctx: Context) {
        ctx.getSharedPreferences(PREF, Context.MODE_PRIVATE).edit().remove(KEY).apply()
        ApiClient.token = null
    }
}
