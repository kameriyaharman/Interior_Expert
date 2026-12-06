import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import { useLocalSearchParams } from 'expo-router';
import { Btn, Card, Chip, Field, H2, Loading, Muted, Row, Screen, notify } from '../components/ui';
import { api } from '../lib/api';
import { takePhoto } from '../lib/photos';
import { useAuth } from '../lib/auth';
import { useProject } from '../lib/useMyProject';
import { C, inr } from '../lib/theme';

const ISSUES = ['Hinge loose', 'Drawer channel', 'Light not working', 'Other'];

export default function Warranty() {
  const { pid } = useLocalSearchParams();
  const { config } = useAuth();
  const { project: p, loading } = useProject(pid);
  const [issue, setIssue] = useState(ISSUES[0]);
  const [desc, setDesc] = useState('');
  const [photo, setPhoto] = useState(null);
  const [rating, setRating] = useState(0);
  const [review, setReview] = useState('');
  const [ref, setRef] = useState({ name: '', phone: '' });
  const [busy, setBusy] = useState('');

  const pick = async () => {
    const ph = await takePhoto();
    if (ph) setPhoto(ph);
  };
  const run = async (key, fn) => { setBusy(key); try { await fn(); } catch (e) { notify('Error', e.message); } finally { setBusy(''); } };

  if (!p && loading) return <Screen back title="Warranty & service"><Loading /></Screen>;
  return (
    <Screen back title="Warranty & service" sub="After handover">
      <Card>
        <H2>🛡 Warranty</H2>
        {(p?.warranties || []).map((w) => <Row key={w.item} left={w.item} right={`${w.years} year${w.years > 1 ? 's' : ''}`} />)}
        {!p?.warranties?.length ? <Muted>Warranty details appear after booking.</Muted> : null}
      </Card>
      <Card>
        <H2>Raise service request</H2>
        <View style={{ flexDirection: 'row', flexWrap: 'wrap' }}>{ISSUES.map((i) => <Chip key={i} label={i} on={issue === i} onPress={() => setIssue(i)} />)}</View>
        <Field placeholder="Describe the problem (optional)" value={desc} onChangeText={setDesc} multiline />
        <Btn kind="light" title={photo ? '📷 Photo added' : '📷 Add photo'} onPress={pick} style={{ marginBottom: 10 }} />
        <Btn title="Submit request" loading={busy === 'sr'} onPress={() => run('sr', async () => {
          const r = await api.upload('service-requests', { project_id: p?.id || '', issue, description: desc }, { photo: photo ? [photo] : [] });
          notify('Request raised', r.message); setDesc(''); setPhoto(null);
        })} />
      </Card>
      <Card>
        <H2>⭐ Rate your experience</H2>
        <View style={{ flexDirection: 'row', marginBottom: 10 }}>
          {[1, 2, 3, 4, 5].map((n) => <Pressable key={n} onPress={() => setRating(n)}><Text style={{ fontSize: 32, color: n <= rating ? C.gold : '#d9d2c5' }}>★</Text></Pressable>)}
        </View>
        <Field placeholder="Tell us about your experience" value={review} onChangeText={setReview} multiline />
        <Btn kind="dark" title="Submit rating" disabled={!rating} loading={busy === 'rv'} onPress={() => run('rv', async () => { await api.post('reviews', { project_id: p?.id, rating, comment: review }); notify('Thank you! 🙏'); setRating(0); setReview(''); })} />
      </Card>
      <Card style={{ backgroundColor: '#fff8ea' }}>
        <H2>🎁 Refer a friend — get {inr(config?.referral_reward || 5000)} on their booking</H2>
        <Field placeholder="Friend's name" value={ref.name} onChangeText={(v) => setRef({ ...ref, name: v })} />
        <Field placeholder="Friend's mobile" keyboardType="phone-pad" value={ref.phone} onChangeText={(v) => setRef({ ...ref, phone: v })} />
        <Btn title="Refer" loading={busy === 'rf'} onPress={() => run('rf', async () => { const r = await api.post('referrals', ref); notify('Thanks!', r.message); setRef({ name: '', phone: '' }); })} />
      </Card>
    </Screen>
  );
}
