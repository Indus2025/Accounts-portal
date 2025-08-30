import { ComponentFixture, TestBed } from '@angular/core/testing';

import { CdfreqviewComponent } from './cdfreqview.component';

describe('CdfreqviewComponent', () => {
  let component: CdfreqviewComponent;
  let fixture: ComponentFixture<CdfreqviewComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ CdfreqviewComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(CdfreqviewComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
