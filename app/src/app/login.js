import { useState } from 'react';
import { KeyboardAvoidingView, Platform, Text, View } from 'react-native';
import { router } from 'expo-router';
import { Btn, Field, Muted, notify } from '../components/ui';
import { api } from '../lib/api';
import { useAuth } from '../lib/auth';
import { C } from '../lib/theme';

export default function Login() {
  const { login, config } = useAuth();
  const [phone, setPhone] = useState('');
  const [code, setCode] = useState('');
  const [name, setName] = useState('');
  const [step, setStep] = useState(1);
  const [hint, setHint] = useState('');
  const [busy, setBusy] = useState(false);

  const sendOtp = async () => {
    setBusy(true);
    try {
      const r = await api.post('auth/otp', { phone });
      setHint(r.hint || 'OTP sent to +91 ' + phone);
      setStep(2);
    } catch (e) {
      notify('Login', e.message);
    } finally {
      setBusy(false);
    }
  };
  const verify = async () => {
    setBusy(true);
    try {
      const r = await api.post('auth/verify', { phone, code, name });
      await login(r.token, r.user);
      router.replace('/');
    } catch (e) {
      notify('Login', e.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <KeyboardAvoidingView behavior={Platform.OS === 'ios' ? 'padding' : undefined} style={{ flex: 1, backgroundColor: C.ink }}>
      <View style={{ flex: 1, justifyContent: 'flex-end', padding: 22 }}>
        <View style={{ flex: 1, justifyContent: 'center', alignItems: 'center' }}>
          <Text style={{ fontSize: 56 }}>🏠</Text>
          <Text style={{ color: '#fff', fontSize: 30, fontWeight: '800', marginTop: 8 }}>
            Interior <Text style={{ color: C.gold2 }}>Expert</Text>
          </Text>
          <Text style={{ color: '#a9a294', letterSpacing: 3, fontSize: 11, marginTop: 4 }}>DESIGN · BUILD · DELIVER</Text>
          <Text style={{ color: '#d8d2c6', marginTop: 6 }}>{config?.tagline || 'One Stop Solution'}</Text>
          <Btn title="📐 Login ke bina quotation banao" onPress={() => router.push('/self-quote')} style={{ marginTop: 22 }} />
        </View>
        <View style={{ backgroundColor: '#fff', borderRadius: 18, padding: 18 }}>
          <Text style={{ fontSize: 22, fontWeight: '800', color: C.ink }}>Your dream home,{'\n'}designed & delivered.</Text>
          <Muted style={{ marginTop: 4, marginBottom: 14 }}>Login with mobile number</Muted>
          {step === 1 ? (
            <>
              <Field placeholder="+91 98XXX XXXXX" keyboardType="phone-pad" value={phone} onChangeText={setPhone} maxLength={14} />
              <Btn title="Get OTP" onPress={sendOtp} loading={busy} disabled={phone.replace(/\D/g, '').length < 10} />
            </>
          ) : (
            <>
              <Muted style={{ marginBottom: 8 }}>{hint}</Muted>
              <Field placeholder="Enter OTP" keyboardType="number-pad" value={code} onChangeText={setCode} maxLength={6} />
              <Field placeholder="Your name (first time only)" value={name} onChangeText={setName} />
              <Btn title="Verify & continue" onPress={verify} loading={busy} disabled={code.length < 4} />
              <Btn title="Change number" kind="light" onPress={() => setStep(1)} style={{ marginTop: 8 }} />
            </>
          )}
        </View>
      </View>
    </KeyboardAvoidingView>
  );
}
